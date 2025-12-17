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

use App\Core\Config;
use App\Core\Controller;
use App\Lib\Mailer;
use App\Services\PasswordPolicyService;
use App\Services\UserVerificationService;

/**
 * Controller for RegistrationController.
 */
class RegistrationController extends Controller
{
    private PasswordPolicyService $policy;
    private UserVerificationService $verification;

    /**
     * Handle __construct.
     * @param \App\Core\App $app
     * @return mixed
     */
    public function __construct(\App\Core\App $app)
    {
        parent::__construct($app);
        $this->policy = new PasswordPolicyService($app->settings());
        $this->verification = new UserVerificationService($app->pdo());
    }

    /**
     * Handle requestAccess.
     * @return void
     */
    public function requestAccess(): void
    {
        $errors = [];
        $success = '';
        $input = $this->request->all();
        $requireVerification = (bool)$this->app->settings()->get('require_account_verification', false);

        if ($this->request->isPost()) {
            [$valid, $errors] = $this->validate($input);
            if ($valid) {
                $userId = $this->createUser($input);
                $this->applyAgeGroupSelections($userId, $input['age_group'] ?? '');

                if ($requireVerification) {
                    $token = $this->verification->generateToken($userId);
                    $emailSent = $this->sendVerificationEmail($input, $token);
                    if ($emailSent) {
                        $success = 'Thanks! Please check your email and click the verification link before an administrator can review your request.';
                    } else {
                        $this->verification->verifyByToken($token);
                        $success = 'Your request was received, but we were unable to send the verification email. Please contact support to ensure timely approval.';
                    }
                } else {
                    $success = 'Your profile request has been submitted. You may now log in once approved.';
                }

                $input = [];
            }
        }

        $this->view('auth/register', [
            'errors' => $errors,
            'success' => $success,
            'input' => $input,
            'requireVerification' => $requireVerification,
            'passwordPolicy' => $this->policy->getPolicy(),
        ], [
            'title' => 'Request Access',
        ]);
    }

    /**
     * Handle verify.
     * @return void
     */
    public function verify(): void
    {
        $token = trim((string)$this->request->query('token', $this->request->input('token', '')));
        $message = '';
        $status = 'success';

        if ($token === '') {
            $message = 'Verification link is missing.';
            $status = 'error';
        } else {
            $userId = $this->verification->verifyByToken($token);
            if ($userId) {
                $message = 'Email verified successfully! An administrator can now review your request.';
            } else {
                $message = 'This verification link is invalid or has already been used.';
                $status = 'error';
            }
        }

        $this->view('auth/verify', [
            'message' => $message,
            'status' => $status,
        ], [
            'title' => 'Verify Email',
        ]);
    }

    private function validate(array $data): array
    {
        $errors = [];
        $required = ['username','email','fname','lname','password','password_confirm','age_group'];
        foreach ($required as $field) {
            if (empty(trim($data[$field] ?? ''))) {
                $errors[$field] = 'This field is required.';
            }
        }

        if (!isset($errors['username']) && !$this->isUsernameAvailable($data['username'])) {
            $errors['username'] = 'Username already exists.';
        }

        if (!isset($errors['email']) && !filter_var($data['email'] ?? '', FILTER_VALIDATE_EMAIL)) {
            $errors['email'] = 'Please enter a valid email address.';
        } elseif (!isset($errors['email']) && !$this->isEmailAvailable($data['email'])) {
            $errors['email'] = 'Email is already in use.';
        }

        if (!isset($errors['password']) && ($data['password'] ?? '') !== ($data['password_confirm'] ?? '')) {
            $errors['password_confirm'] = 'Passwords do not match.';
        }

        if (!isset($errors['password'])) {
            $policyErrors = $this->policy->validate($data['password'] ?? '');
            if (!empty($policyErrors)) {
                $errors['password'] = implode(' ', $policyErrors);
            }
        }

        $allowedGroups = $this->ageGroups();
        if (!isset($errors['age_group']) && !in_array($data['age_group'] ?? '', $allowedGroups, true)) {
            $errors['age_group'] = 'Please choose a valid age group.';
        }

        return [empty($errors), $errors];
    }

    private function isUsernameAvailable(string $username): bool
    {
        $stmt = $this->app->pdo()->prepare("SELECT COUNT(*) FROM users WHERE LOWER(username) = LOWER(:u)");
        $stmt->execute(['u' => $username]);
        return (int)$stmt->fetchColumn() === 0;
    }

    private function isEmailAvailable(string $email): bool
    {
        $stmt = $this->app->pdo()->prepare("SELECT COUNT(*) FROM users WHERE LOWER(email) = LOWER(:e)");
        $stmt->execute(['e' => $email]);
        return (int)$stmt->fetchColumn() === 0;
    }

    private function createUser(array $data): int
    {
        $stmt = $this->app->pdo()->prepare("
            INSERT INTO users (username, email, fName, lName, password_hash, phone, school, parents,
                               address, city, state, zip, dob, interests, is_approved, created_at)
            VALUES (:username, :email, :fname, :lname, :password, :phone, :school, :parents,
                    :address, :city, :state, :zip, :dob, :interests, 0, NOW())
        ");
        $stmt->execute([
            'username' => trim($data['username']),
            'email' => trim($data['email']),
            'fname' => trim($data['fname']),
            'lname' => trim($data['lname']),
            'password' => password_hash($data['password'], PASSWORD_DEFAULT),
            'phone' => $data['phone'] ?? null,
            'school' => $data['school'] ?? null,
            'parents' => $data['parents'] ?? null,
            'address' => $data['address'] ?? null,
            'city' => $data['city'] ?? null,
            'state' => $data['state'] ?? null,
            'zip' => $data['zip'] ?? null,
            'dob' => $data['dob'] ?: null,
            'interests' => $data['interests'] ?? null,
        ]);
        return (int)$this->app->pdo()->lastInsertId();
    }

    private function applyAgeGroupSelections(int $userId, string $ageGroup): void
    {
        $ageGroup = trim($ageGroup);
        if ($ageGroup === '' || !in_array($ageGroup, $this->ageGroups(), true)) {
            return;
        }

        $pdo = $this->app->pdo();

        // Set Bible Game Group
        $groupStmt = $pdo->prepare("SELECT id FROM bible_memory_groups WHERE LOWER(name) = LOWER(:name) LIMIT 1");
        $groupStmt->execute(['name' => $ageGroup]);
        $groupId = $groupStmt->fetchColumn();
        if ($groupId) {
            $stmt = $pdo->prepare("
                INSERT INTO user_memory_groups (user_id, group_id)
                VALUES (:uid, :gid)
                ON DUPLICATE KEY UPDATE group_id = VALUES(group_id)
            ");
            $stmt->execute(['uid' => $userId, 'gid' => $groupId]);
        }

        // Assign matching role for ACL
        $roleStmt = $pdo->prepare("SELECT id FROM roles WHERE LOWER(name) = LOWER(:name) LIMIT 1");
        $roleStmt->execute(['name' => $ageGroup]);
        $roleId = $roleStmt->fetchColumn();
        if ($roleId) {
            $stmt = $pdo->prepare("
                INSERT INTO user_roles (user_id, role_id)
                VALUES (:uid, :rid)
                ON DUPLICATE KEY UPDATE role_id = role_id
            ");
            $stmt->execute(['uid' => $userId, 'rid' => $roleId]);
        }
    }

    private function ageGroups(): array
    {
        return ['Junior', 'Teen', 'Adult'];
    }

    private function sendVerificationEmail(array $data, string $token): bool
    {
        $config = $this->app->settings()->mailConfig();
        if (empty($config['host'])) {
            return false;
        }

        $mailer = new Mailer($config);
        $siteTitle = $this->app->settings()->get('site_title', Config::get('app.name', 'My PHP Site'));
        $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
        $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
        $verifyUrl = sprintf('%s://%s/register/verify?token=%s', $scheme, $host, urlencode($token));

        $body = sprintf(
            '<p>Hello %s %s,</p><p>Thank you for requesting access to %s. Please confirm your email by clicking the button below:</p>
            <p><a href="%s" style="display:inline-block;padding:10px 16px;background:#0d6efd;color:#fff;border-radius:4px;text-decoration:none;">Verify Email</a></p>
            <p>If the button does not work, copy and paste this link into your browser:<br>%s</p>
            <p>Once verified, an administrator will review your request.</p>',
            htmlspecialchars($data['fname'] ?? '', ENT_QUOTES, 'UTF-8'),
            htmlspecialchars($data['lname'] ?? '', ENT_QUOTES, 'UTF-8'),
            htmlspecialchars($siteTitle, ENT_QUOTES, 'UTF-8'),
            $verifyUrl,
            $verifyUrl
        );

        return $mailer->send(
            ['email' => trim($data['email']), 'name' => trim(($data['fname'] ?? '') . ' ' . ($data['lname'] ?? ''))],
            $siteTitle . ' - Verify Your Email',
            $body,
            true
        );
    }
}
