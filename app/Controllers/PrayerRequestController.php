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
use App\Services\PrayerRequestService;
use App\Core\Config;
use App\Services\AdminLogger;

/**
 * Controller for PrayerRequestController.
 */
class PrayerRequestController extends Controller
{
    private PrayerRequestService $service;

    /**
     * Handle __construct.
     * @param App $app
     * @return mixed
     */
    public function __construct(App $app)
    {
        parent::__construct($app);
        $this->service = new PrayerRequestService($app->pdo());
    }

    /**
     * Handle store.
     * @return void
     */
    public function store(): void
    {
        if (!$this->request->isPost()) {
            $this->json(['error' => 'Invalid request method.'], 405);
            return;
        }

        try {
            $id = $this->service->create($this->request->input());
            $this->notifyPastor($id);
        } catch (\Throwable $e) {
            $this->json(['error' => $e->getMessage()], 422);
            return;
        }

        $this->json(['success' => true]);
    }

    private function notifyPastor(int $requestId): void
    {
        $email = (string)$this->app->settings()->get('prayer_request_email', Config::get('app.prayer_request_email', ''));
        if (!$email) {
            return;
        }

        $stmt = $this->app->pdo()->prepare("SELECT * FROM prayer_requests WHERE id = :id LIMIT 1");
        $stmt->execute(['id' => $requestId]);
        $request = $stmt->fetch(\PDO::FETCH_ASSOC);
        if (!$request) {
            return;
        }

        $subject = 'New Prayer Request from ' . $request['requester_name'];
        $body = "<p>A new prayer request has been submitted.</p>"
            . "<p><strong>Name:</strong> " . htmlspecialchars($request['requester_name']) . "<br>"
            . "<strong>Email:</strong> " . htmlspecialchars($request['requester_email'] ?? 'N/A') . "<br>"
            . "<strong>Phone:</strong> " . htmlspecialchars($request['requester_phone'] ?? 'N/A') . "</p>"
            . "<p><strong>Request:</strong><br>" . nl2br(htmlspecialchars($request['request_text'])) . "</p>";

        $mailer = new Mailer($this->app->settings()->mailConfig());
        try {
            $sent = $mailer->send($email, $subject, $body, true);
        } catch (\Throwable $e) {
            $this->logMailFailure($requestId, $email, $e->getMessage());
            return;
        }

        if (!$sent) {
            $this->logMailFailure($requestId, $email, 'Mailer returned false');
        }
    }

    private function logMailFailure(int $requestId, string $email, string $reason): void
    {
        $context = [
            'request_id' => $requestId,
            'target_email' => $email,
            'reason' => $reason,
        ];
        try {
            $this->app->errorLogger()->log('error', 'Prayer request email failed: ' . $reason, $context);
        } catch (\Throwable $ignored) {
        }

        try {
            $logger = new AdminLogger($this->app->pdo());
            $logger->log('system', sprintf('Prayer request email failed for ID %d (%s): %s', $requestId, $email ?: 'no email configured', $reason));
        } catch (\Throwable $ignored) {
        }
    }
}
