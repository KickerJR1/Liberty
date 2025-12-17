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
use App\Lib\Mailer;
use PDO;

/**
 * Controller for SupportRequestController.
 */
class SupportRequestController extends Controller
{
    private PDO $pdo;
    private Mailer $mailer;

    /**
     * Handle __construct.
     * @param App $app
     * @return mixed
     */
    public function __construct(App $app)
    {
        parent::__construct($app);
        $this->pdo = $app->pdo();
        $this->mailer = new Mailer($app->settings()->mailConfig());
    }

    /**
     * Handle store.
     * @return void
     */
    public function store(): void
    {
        if (!$this->request->isPost()) {
            $this->json(['error' => 'Method not allowed'], 405);
            return;
        }

        $name = trim((string)$this->request->input('name', ''));
        $email = trim((string)$this->request->input('email', ''));
        $message = trim((string)$this->request->input('message', ''));

        if ($name === '' || $email === '' || $message === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $this->json(['error' => 'Please provide name, a valid email, and details.'], 422);
            return;
        }

        $stmt = $this->pdo->prepare("
            INSERT INTO support_requests (name, email, message)
            VALUES (:n, :e, :m)
        ");
        $stmt->execute(['n' => $name, 'e' => $email, 'm' => $message]);
        $requestId = (int)$this->pdo->lastInsertId();

        $adminEmail = (string)$this->app->settings()->get('admin_email', '');
        $subject = 'Support request #' . $requestId;
        $body = nl2br(htmlspecialchars($message));
        $body .= '<br><br><strong>From:</strong> ' . htmlspecialchars($name) . ' (' . htmlspecialchars($email) . ')';

        $recipients = [];
        if ($adminEmail) {
            $recipients[] = $adminEmail;
        }
        $recipients[] = $email;

        if (!empty($recipients)) {
            $this->mailer->send($recipients, $subject, $body, true);
        }

        $this->json(['success' => true, 'message' => 'Your request has been sent.']);
    }
}
