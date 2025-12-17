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
use App\Services\UpdateService;
use App\Support\AccessLevel;
use PDO;

/**
 * Controller for UpdatesController.
 */
class UpdatesController extends BaseController
{
    private UpdateService $updates;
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
        $this->updates = new UpdateService($this->pdo);
    }

    /**
     * Handle index.
     * @return void
     */
    public function index(): void
    {
        $requiredLevel = $this->request->isPost() ? AccessLevel::SUBMIT : AccessLevel::READ;
        $this->requirePermission('admin/updates', $requiredLevel);

        $errors = [];
        $success = '';
        $input = [
            'title' => (string)$this->request->input('title', ''),
            'message' => (string)$this->request->input('message', ''),
            'send_email' => (int)$this->request->input('send_email', 1),
        ];

        if ($this->request->isPost()) {
            $title = trim($input['title']);
            $message = trim($input['message']);
            $sendEmail = (int)$input['send_email'] === 1;

            if ($title === '') {
                $errors[] = 'Title is required.';
            }
            if ($message === '') {
                $errors[] = 'Message is required.';
            }

            if (empty($errors)) {
                $currentUser = $this->app->auth()->currentUser();
                $updateId = $this->updates->create($title, $message, $currentUser['id'] ?? null, $sendEmail);
                $emailResult = null;

                if ($sendEmail) {
                    $recipients = $this->recipientList();
                    if (!empty($recipients)) {
                        $mailer = new Mailer($this->app->settings()->mailConfig());
                        $subject = $title;
                        $emailBody = nl2br(htmlspecialchars($message));
                        $emailResult = $mailer->send($recipients, $subject, $emailBody, true);
                    } else {
                        $errors[] = 'No approved users with email addresses were found.';
                    }
                }

                if (empty($errors)) {
                    $this->logger->log($currentUser['username'] ?? 'system', "Posted site update #{$updateId} ({$title}).");
                    $this->redirect('/');
                } elseif ($emailResult === false) {
                    $errors[] = 'Unable to send emails. The update was posted on the site, but emails failed.';
                }
            }
        }

        $recent = $this->updates->latest(10);

        $this->view('admin/updates/index', [
            'errors' => $errors,
            'success' => $success,
            'input' => $input,
            'recentUpdates' => $recent,
        ], [
            'title' => 'Share Updates',
        ]);
    }

    private function recipientList(): array
    {
        $stmt = $this->pdo->query("
            SELECT username, email
            FROM users
            WHERE email IS NOT NULL
              AND email <> ''
              AND is_approved = 1
        ");
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
        return array_map(static fn ($row) => [
            'email' => $row['email'],
            'name' => $row['username'] ?? null,
        ], $rows);
    }
}
