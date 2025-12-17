<?php
/**
 * This file is part of the Liberty Baptist application.
 *
 * PHP version 8
 *
 * @category Controller
 * @package  App\Controllers
 */
namespace App\Controllers;

use App\Core\App;
use App\Core\Controller;
use App\Lib\Mailer;
use DateInterval;
use DateTimeImmutable;
use PDO;

/**
 * Controller for PasswordResetController.
 */
class PasswordResetController extends Controller
{
    private PDO $pdo;

    /**
     * Handle __construct.
     * @param App $app
     * @return mixed
     */
    public function __construct(App $app)
    {
        parent::__construct($app);
        $this->pdo = $app->pdo();
    }

    /**
     * Handle request.
     * @return void
     */
    public function request(): void
    {
        $error = '';
        $success = '';
        $input = [
            'username' => '',
            'email' => '',
        ];

        if ($this->request->isPost()) {
            $input['username'] = trim((string)$this->request->input('username', ''));
            $input['email'] = trim((string)$this->request->input('email', ''));

            if ($input['username'] === '' || $input['email'] === '') {
                $error = 'Both username and email are required.';
            } elseif (!filter_var($input['email'], FILTER_VALIDATE_EMAIL)) {
                $error = 'Please provide a valid email address.';
            } else {
                $user = $this->findUserByUsername($input['username']);
                if ($user && strcasecmp($user['email'], $input['email']) === 0) {
                    $token = $this->createResetToken((int)$user['id']);
                    if ($token) {
                        $this->sendResetEmail($user, $token);
                    }
                }

                $success = 'If the provided information matches our records, an email with reset instructions will arrive shortly.';
                $error = '';
                $input = ['username' => '', 'email' => ''];
            }
        }

        $this->view('auth/forgot_password', [
            'error' => $error,
            'success' => $success,
            'input' => $input,
        ], [
            'title' => 'Forgot Password',
        ]);
    }

    /**
     * Handle reset.
     * @return void
     */
    public function reset(): void
    {
        $error = '';
        $success = '';
        $showForm = false;
        $username = '';
        $token = trim((string)($this->request->isPost()
            ? $this->request->input('token', '')
            : $this->request->query('token', '')
        ));

        if ($token === '') {
            $error = 'Reset token is missing. Please use the link from your email.';
        } else {
            $record = $this->findValidToken($token);
            if (!$record) {
                $error = 'This password reset link is invalid, expired, or has already been used.';
            } else {
                $showForm = true;
                $username = $record['username'] ?? '';

                if ($this->request->isPost()) {
                    $password = (string)$this->request->input('password', '');
                    $confirm = (string)$this->request->input('password_confirmation', '');
                    $minLength = 8;

                    if ($password === '' || $confirm === '') {
                        $error = 'Please enter and confirm your new password.';
                    } elseif ($password !== $confirm) {
                        $error = 'Passwords do not match.';
                    } elseif (strlen($password) < $minLength) {
                        $error = "Password must be at least {$minLength} characters.";
                    } else {
                        $hash = password_hash($password, PASSWORD_DEFAULT);
                        $this->pdo->beginTransaction();
                        try {
                            $updateUser = $this->pdo->prepare("UPDATE users SET password_hash = :hash WHERE id = :id");
                            $updateUser->execute([
                                'hash' => $hash,
                                'id' => $record['user_id'],
                            ]);

                            $markToken = $this->pdo->prepare("UPDATE password_resets SET used_at = NOW() WHERE id = :id");
                            $markToken->execute(['id' => $record['id']]);

                            $this->pdo->commit();
                            $success = 'Your password has been reset. You can now log in with the new password.';
                            $showForm = false;
                        } catch (\Throwable $e) {
                            $this->pdo->rollBack();
                            $error = 'Unable to reset password right now. Please try again.';
                        }
                    }
                }
            }
        }

        $this->view('auth/reset_password', [
            'error' => $error,
            'success' => $success,
            'showForm' => $showForm,
            'token' => $token,
            'username' => $username,
        ], [
            'title' => 'Reset Password',
        ]);
    }

    private function findUserByUsername(string $username): ?array
    {
        $stmt = $this->pdo->prepare("SELECT id, username, email, is_approved FROM users WHERE username = :username LIMIT 1");
        $stmt->execute(['username' => $username]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$user) {
            return null;
        }
        if ((int)($user['is_approved'] ?? 0) !== 1) {
            return null;
        }
        return $user;
    }

    private function createResetToken(int $userId): ?string
    {
        try {
            $this->pdo->prepare("DELETE FROM password_resets WHERE user_id = :uid")->execute(['uid' => $userId]);
            $token = bin2hex(random_bytes(32));
            $hash = hash('sha256', $token);
            $expires = (new DateTimeImmutable())->add(new DateInterval('PT1H'))->format('Y-m-d H:i:s');

            $stmt = $this->pdo->prepare("
                INSERT INTO password_resets (user_id, token_hash, expires_at)
                VALUES (:uid, :token, :expires)
            ");
            $stmt->execute([
                'uid' => $userId,
                'token' => $hash,
                'expires' => $expires,
            ]);

            return $token;
        } catch (\Throwable $e) {
            error_log('Unable to create password reset token: ' . $e->getMessage());
            return null;
        }
    }

    private function findValidToken(string $token): ?array
    {
        $hash = hash('sha256', $token);
        $stmt = $this->pdo->prepare("
            SELECT pr.*, u.username
            FROM password_resets pr
            JOIN users u ON u.id = pr.user_id
            WHERE pr.token_hash = :token
              AND pr.used_at IS NULL
              AND pr.expires_at >= NOW()
            LIMIT 1
        ");
        $stmt->execute(['token' => $hash]);
        return $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
    }

    private function sendResetEmail(array $user, string $token): void
    {
        $config = $this->app->settings()->mailConfig();
        if (empty($config['host'])) {
            return;
        }

        $mailer = new Mailer($config);
        $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
        $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
        $resetUrl = sprintf('%s://%s/reset-password?token=%s', $scheme, $host, urlencode($token));
        $siteTitle = $this->app->settings()->get('site_title', $config['from_name'] ?? 'My PHP Site');

        $body = sprintf(
            '<p>Hello %s,</p>
            <p>We received a request to reset the password for your account on %s. Click the button below to choose a new password. The link expires in one hour.</p>
            <p><a href="%s" style="display:inline-block;padding:10px 16px;background-color:#0d6efd;color:#fff;border-radius:4px;text-decoration:none;">Reset Password</a></p>
            <p>If you did not request this change, you can safely ignore this email. The link will expire automatically.</p>
            <p>Reset link: %s</p>',
            htmlspecialchars($user['username'] ?? '', ENT_QUOTES, 'UTF-8'),
            htmlspecialchars($siteTitle, ENT_QUOTES, 'UTF-8'),
            $resetUrl,
            $resetUrl
        );

        $mailer->send(
            ['email' => $user['email'], 'name' => $user['username']],
            $siteTitle . ' - Password Reset',
            $body,
            true
        );
    }

}
