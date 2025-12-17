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
use App\Core\Config;
use App\Services\PastorScheduleService;
use App\Lib\Mailer;
use App\Services\NotificationService;

/**
 * Controller for PastorAppointmentController.
 */
class PastorAppointmentController extends Controller
{
    private PastorScheduleService $schedule;
    private Mailer $mailer;
    private NotificationService $notifications;

    /**
     * Handle __construct.
     * @param App $app
     * @return mixed
     */
    public function __construct(App $app)
    {
        parent::__construct($app);
        $this->schedule = new PastorScheduleService($app->pdo());
        $this->mailer = new Mailer($app->settings()->mailConfig());
        $this->notifications = $app->notifications();
    }

    /**
     * Handle index.
     * @return void
     */
    public function index(): void
    {
        if (!$this->app->auth()->isAuthenticated()) {
            $this->redirect('/login?redirect=' . urlencode($this->request->uri()));
        }

        $this->view('pastor/appointment_request', [
            'pastors' => $this->schedule->pastors(),
        ], [
            'title' => 'Request a Pastor Appointment',
        ]);
    }

    /**
     * Handle slots.
     * @return void
     */
    public function slots(): void
    {
        if (!$this->app->auth()->isAuthenticated()) {
            $this->json(['error' => 'Unauthorized'], 401);
            return;
        }

        $pastorId = (int)$this->request->input('pastor_id', $this->request->query('pastor_id', 0));
        $date = trim((string)$this->request->input('date', $this->request->query('date', '')));

        if ($pastorId < 1 || !$this->validDate($date)) {
            $this->json(['error' => 'Please select a pastor and valid date.'], 422);
            return;
        }

        $slots = $this->schedule->availableSlots($pastorId, $date, 30);
        $this->json(['slots' => $slots]);
    }

    /**
     * Handle submit.
     * @return void
     */
    public function submit(): void
    {
        if (!$this->app->auth()->isAuthenticated()) {
            $this->json(['error' => 'Unauthorized'], 401);
            return;
        }
        if (!$this->request->isPost()) {
            $this->json(['error' => 'Invalid method'], 405);
            return;
        }
        $this->validateCsrfToken();

        $pastorId = (int)$this->request->input('pastor_id', 0);
        $date = trim((string)$this->request->input('date', ''));
        $time = trim((string)$this->request->input('time', ''));
        $topic = trim((string)$this->request->input('topic', ''));
        if ($pastorId < 1 || !$this->validDate($date) || !$this->validTime($time) || $topic === '') {
            $this->json(['error' => 'Please provide pastor, date, time, and topic.'], 422);
            return;
        }

        $slots = $this->schedule->availableSlots($pastorId, $date, 30);
        if (!in_array($time, $slots, true)) {
            $this->json(['error' => 'The selected time is no longer available.'], 409);
            return;
        }

        $user = $this->app->auth()->currentUser();
        if (!$user) {
            $this->json(['error' => 'Unauthorized'], 401);
            return;
        }

        $id = $this->schedule->createAppointment((int)$user['id'], $pastorId, $topic, $date, $time);

        $this->sendPastorEmail($pastorId, $topic, $date, $time, $user);
        $this->createPastorNotification($pastorId, $topic, $date, $time, $user);

        $this->json(['success' => true, 'id' => $id]);
    }

    /**
     * Handle respond.
     * @return void
     */
    public function respond(): void
    {
        $token = trim((string)$this->request->input('token', $this->request->query('token', '')));
        $appointmentId = (int)$this->request->input('id', $this->request->query('id', 0));
        if ($token === '' || $appointmentId < 1) {
            $this->abort(404);
        }

        $appointment = $this->schedule->findByResponseToken($token);
        $invalid = !$appointment || (int)$appointment['id'] !== $appointmentId;
        if ($invalid) {
            $appointment = null;
        }

        $message = '';
        $error = '';
        $decisionComplete = false;

        if ($invalid) {
            $error = 'This appointment is no longer awaiting a response.';
            $decisionComplete = true;
        } elseif ($this->request->isPost()) {
            $this->validateCsrfToken();
            $decision = strtolower((string)$this->request->input('decision', ''));
            if (!in_array($decision, ['accept', 'decline'], true)) {
                $error = 'Please select a valid response.';
            } else {
                $accepted = $decision === 'accept';
                $updated = $this->schedule->recordRequesterDecision((int)$appointment['id'], $accepted);
                if ($updated) {
                    $decisionComplete = true;
                    $message = $accepted
                        ? 'You accepted the new appointment time.'
                        : 'You declined the proposed time. The pastor will reach back out.';
                    $this->notifyPastorOfRequesterDecision($appointment, $decision);
                } else {
                    $error = 'This appointment is no longer awaiting a response.';
                    $decisionComplete = true;
                }
            }
        }

        $this->view('pastor/appointment_response', [
            'appointment' => $appointment,
            'token' => $token,
            'formatted' => [
                'requested' => $appointment ? $this->formatDateTime($appointment['requested_time'] ?? '') : '',
                'suggested' => $appointment ? $this->formatDateTime($appointment['suggested_time'] ?? '') : '',
            ],
            'decisionComplete' => $decisionComplete,
            'message' => $message,
            'error' => $error,
            'canRespond' => !$decisionComplete && !$invalid,
        ], [
            'title' => 'Respond to Pastor Appointment',
        ]);
    }

    private function sendPastorEmail(int $pastorId, string $topic, string $date, string $time, array $requester): void
    {
        $pastor = $this->schedule->pastor($pastorId);
        if (!$pastor || empty($pastor['email'])) {
            return;
        }
        $subject = 'New Pastor Appointment Request';
        $body = sprintf(
            'You have a new appointment request from %s for %s at %s %s.',
            htmlspecialchars($requester['username'] ?? 'Unknown', ENT_QUOTES),
            htmlspecialchars($topic, ENT_QUOTES),
            $date,
            $time
        );
        $this->mailer->send($pastor['email'], $subject, nl2br($body));
    }

    private function createPastorNotification(int $pastorId, string $topic, string $date, string $time, array $requester): void
    {
        $title = 'New appointment request';
        $body = sprintf(
            '%s requested %s %s (%s).',
            $requester['username'] ?? 'Unknown',
            $date,
            $time,
            $topic
        );
        $this->notifications->create($pastorId, $title, $body, '/admin/pastor/calendar');
    }

    private function validDate(string $value): bool
    {
        $dt = \DateTime::createFromFormat('Y-m-d', $value);
        return $dt && $dt->format('Y-m-d') === $value;
    }

    private function validTime(string $value): bool
    {
        return (bool)preg_match('/^(?:[01]\\d|2[0-3]):[0-5]\\d$/', $value);
    }

    private function formatDateTime(?string $value): string
    {
        if (!$value) {
            return '';
        }
        try {
            $dt = new \DateTimeImmutable($value);
            return $dt->format('M j, Y g:ia');
        } catch (\Throwable $e) {
            return $value;
        }
    }

    private function notifyPastorOfRequesterDecision(array $appointment, string $decision): void
    {
        $requester = $appointment['requester_name'] ?? 'A requester';
        $topic = $appointment['topic'] ?? 'an appointment';
        $suggested = $this->formatDateTime($appointment['suggested_time'] ?? '');
        $statusText = $decision === 'accept' ? 'accepted' : 'declined';
        $body = sprintf(
            '%s %s the proposed time for %s.',
            $requester,
            $statusText,
            $topic
        );
        if ($decision === 'accept' && $suggested !== '') {
            $body .= ' Confirmed time: ' . $suggested . '.';
        }
        if ($decision === 'decline') {
            $body .= ' The appointment has returned to pending status.';
        }
        $pastorId = (int)($appointment['pastor_id'] ?? 0);
        if ($pastorId > 0) {
            $this->notifications->create(
                $pastorId,
                'Appointment response received',
                $body,
                '/pastor/appointments/pending'
            );
        }
        $pastorEmail = $appointment['pastor_email'] ?? '';
        if ($pastorEmail) {
            $emailBody = $body . "\n\nView details: " . $this->buildAbsoluteUrl('/admin/pastor/calendar');
            $this->mailer->send($pastorEmail, 'Appointment response update', nl2br($emailBody));
        }
    }

    private function buildAbsoluteUrl(string $path): string
    {
        $base = rtrim((string)Config::get('app.url', ''), '/');
        if ($base === '') {
            $scheme = $this->request->isSecure() ? 'https' : 'http';
            $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
            $base = $scheme . '://' . $host;
        }
        return rtrim($base, '/') . '/' . ltrim($path, '/');
    }
}
