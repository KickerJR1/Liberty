<?php
/**
 * This file is part of the Liberty Baptist application.
 *
 * PHP version 8
 *
 * @category Controller
 * @package  App\Controllers
 */
namespace App\Controllers\Admin;

use App\Core\App;
use App\Lib\Mailer;
use App\Support\AccessLevel;
use PDO;

/**
 * Controller for EmailController.
 */
class EmailController extends BaseController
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
     * Handle index.
     * @return void
     */
    public function index(): void
    {
        $requiredLevel = $this->request->isPost() ? AccessLevel::SUBMIT : AccessLevel::READ;
        $this->requirePermission('admin/email', $requiredLevel);

        $errors = [];
        $success = '';
        $input = $this->request->all();
        $users = $this->pdo->query("SELECT id, username, email FROM users WHERE email IS NOT NULL AND email <> '' ORDER BY username")
            ->fetchAll(PDO::FETCH_ASSOC);
        $roles = $this->pdo->query("SELECT id, name FROM roles ORDER BY name")->fetchAll(PDO::FETCH_ASSOC);

        if ($this->request->isPost()) {
            $this->validateCsrfToken();
            $recipients = array_filter(array_map('intval', (array)$this->request->input('recipients', [])));
            $roleIds = array_filter(array_map('intval', (array)$this->request->input('recipient_roles', [])));
            $subject = trim($this->request->input('subject', ''));
            $message = trim($this->request->input('message', ''));
            $isHtml = (int)$this->request->input('is_html', 1) === 1;

            if (empty($recipients) && empty($roleIds)) {
                $errors[] = 'Please select at least one recipient or role.';
            }
            if ($subject === '') {
                $errors[] = 'Subject is required.';
            }
            if ($message === '') {
                $errors[] = 'Message body is required.';
            }

            if (empty($errors)) {
                $map = $this->resolveRecipients($recipients, $roleIds, $users);
                if (empty($map)) {
                    $errors[] = 'No valid recipients selected.';
                } else {
                    $attachments = $this->processAttachments($errors);
                    if (!empty($errors)) {
                        foreach ($attachments as $attachment) {
                            if (is_file($attachment['path'])) {
                                unlink($attachment['path']);
                            }
                        }
                    } elseif (empty($errors)) {
                        $config = $this->app->settings()->mailConfig();
                        $mailer = new Mailer($config);
                        $sent = $mailer->send($map, $subject, $message, $isHtml, $attachments);
                        foreach ($attachments as $attachment) {
                            if (is_file($attachment['path'])) {
                                unlink($attachment['path']);
                            }
                        }
                        if ($sent) {
                            $this->logEmail($map, $subject, $message, $isHtml);
                            $success = 'Email sent successfully.';
                            $input = [];
                        } else {
                            $errors[] = 'Unable to send email. Check mail settings.';
                        }
                    }
                }
            }
        }

        $this->view('admin/email/index', [
            'users' => $users,
            'roles' => $roles,
            'errors' => $errors,
            'success' => $success,
            'input' => $input,
        ], [
            'title' => 'Send Email',
        ]);
    }

    private function processAttachments(array &$errors): array
    {
        $files = $_FILES['attachments'] ?? null;
        if (!$files || empty($files['name'])) {
            return [];
        }

        $attachments = [];
        $count = is_array($files['name']) ? count($files['name']) : 0;
        $maxSize = 5 * 1024 * 1024; // 5 MB per file
        for ($i = 0; $i < $count; $i++) {
            if ($files['error'][$i] !== UPLOAD_ERR_OK || $files['name'][$i] === '') {
                continue;
            }
            if (!empty($files['size'][$i]) && $files['size'][$i] > $maxSize) {
                $errors[] = 'Attachment "' . htmlspecialchars($files['name'][$i]) . '" exceeds the 5MB limit.';
                continue;
            }
            $tmpPath = tempnam(sys_get_temp_dir(), 'mail_attach_');
            if (!move_uploaded_file($files['tmp_name'][$i], $tmpPath)) {
                $errors[] = 'Unable to process attachment: ' . htmlspecialchars($files['name'][$i]);
                continue;
            }
            $attachments[] = [
                'path' => $tmpPath,
                'name' => basename($files['name'][$i]),
            ];
        }
        return $attachments;
    }

    /**
     * @param array<int> $userIds
     * @param array<int> $roleIds
     * @param array<int,array<string,mixed>> $allUsers
     * @return array<int,array{email:string,name:string}>
     */
    private function resolveRecipients(array $userIds, array $roleIds, array $allUsers): array
    {
        $map = [];
        $userLookup = [];
        foreach ($allUsers as $user) {
            $userLookup[(int)$user['id']] = $user;
        }

        foreach ($userIds as $id) {
            if (isset($userLookup[$id])) {
                $map[$id] = [
                    'email' => $userLookup[$id]['email'],
                    'name' => $userLookup[$id]['username'],
                ];
            }
        }

        if (!empty($roleIds)) {
            $placeholders = implode(',', array_fill(0, count($roleIds), '?'));
            $stmt = $this->pdo->prepare("
                SELECT DISTINCT u.id, u.username, u.email
                FROM users u
                INNER JOIN user_roles ur ON ur.user_id = u.id
                WHERE ur.role_id IN ($placeholders)
                  AND u.email IS NOT NULL AND u.email <> ''
            ");
            $stmt->execute($roleIds);
            $roleUsers = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
            foreach ($roleUsers as $ru) {
                $uid = (int)$ru['id'];
                $map[$uid] = [
                    'email' => $ru['email'],
                    'name' => $ru['username'],
                ];
            }
        }

        return array_values($map);
    }

    private function logEmail(array $recipients, string $subject, string $body, bool $isHtml): void
    {
        $sender = $this->app->auth()->currentUser();
        $recipientList = array_map(static function ($recipient) {
            $email = $recipient['email'] ?? '';
            $name = $recipient['name'] ?? '';
            return trim($name ? "{$name} <{$email}>" : $email);
        }, $recipients);

        try {
            $stmt = $this->pdo->prepare("
                INSERT INTO email_logs (sender_id, sender_name, recipients, subject, body, is_html, sent_at)
                VALUES (:sid, :sname, :recipients, :subject, :body, :html, NOW())
            ");
            $stmt->execute([
                ':sid' => $sender['id'] ?? null,
                ':sname' => $sender['username'] ?? 'system',
                ':recipients' => implode(', ', $recipientList),
                ':subject' => $subject,
                ':body' => $body,
                ':html' => $isHtml ? 1 : 0,
            ]);
        } catch (\Throwable $e) {
            error_log('Failed to log email: ' . $e->getMessage());
        }
    }
}
