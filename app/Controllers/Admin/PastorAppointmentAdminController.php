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
use App\Core\Controller;
use App\Core\Config;
use App\Services\PastorScheduleService;
use App\Lib\Mailer;
use App\Support\PastorAppointmentTemplate;

/**
 * Controller for PastorAppointmentAdminController.
 */
class PastorAppointmentAdminController extends Controller
{
    private PastorScheduleService $schedule;
    private Mailer $mailer;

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
    }

    /**
     * Handle unaccepted.
     * @return void
     */
    public function unaccepted(): void
    {
        $this->requirePastor(true);
        $current = $this->app->auth()->currentUser();
        $appointments = $this->schedule->unacceptedAppointments((int)$current['id']);
        $this->json(['appointments' => $appointments]);
    }

    /**
     * Handle updateStatus.
     * @return void
     */
    public function updateStatus(): void
    {
        $this->requirePastor(true);
        if (!$this->request->isPost()) {
            $this->json(['error' => 'Invalid method'], 405);
            return;
        }
        $this->validateCsrfToken();
        $id = (int)$this->request->input('id', 0);
        $status = strtolower((string)$this->request->input('status', 'pending'));
        $reply = trim((string)$this->request->input('reply', ''));
        $suggestDate = trim((string)$this->request->input('suggested_date', ''));
        $suggestTime = trim((string)$this->request->input('suggested_time', ''));
        $suggested = null;
        if ($status === 'suggested' && $suggestDate && $suggestTime) {
            $suggested = "{$suggestDate} {$suggestTime}:00";
        }

        if ($id < 1) {
            $this->json(['error' => 'Missing appointment id'], 422);
            return;
        }
        $allowed = ['accepted','denied','suggested','deleted'];
        if (!in_array($status, $allowed, true)) {
            $this->json(['error' => 'Invalid status'], 422);
            return;
        }

        $pastorId = (int)$this->app->auth()->currentUser()['id'];
        $match = $this->schedule->findAppointment($id, $pastorId);
        if (!$match) {
            $this->json(['error' => 'Appointment not found'], 404);
            return;
        }

        $this->schedule->updateStatus($id, $status, $reply, $suggested);
        $updated = $this->schedule->findAppointment($id, $pastorId) ?? $match;
        if ($updated) {
            $this->notifyRequester($updated);
        }
        $count = $this->schedule->pendingCount($pastorId);

        $this->json(['success' => true, 'pendingCount' => $count]);
    }

    private function notifyRequester(array $appt): void
    {
        $email = $appt['requester_email'] ?? '';
        if (!$email) {
            return;
        }
        $templates = PastorAppointmentTemplate::resolve(
            $this->app->settings()->get('pastor_appointment_email_templates', [])
        );
        $status = strtolower($appt['status'] ?? '');
        $template = $templates[$status] ?? $templates['accepted'];
        $data = $this->buildTemplateData($appt);
        $subject = $this->renderTemplate($template['subject'] ?? 'Appointment update', $data);
        $body = $this->renderTemplate($template['body'] ?? 'Appointment update', $data);
        $this->mailer->send($email, $subject, nl2br($body));
    }

    /**
     * Handle pendingPage.
     * @return void
     */
    public function pendingPage(): void
    {
        $user = $this->requirePastorPage();
        $appointments = $this->schedule->unacceptedAppointments((int)$user['id']);
        $this->view('pastor/appointments/pending', [
            'appointments' => $appointments,
            'csrfToken' => $this->csrfToken(),
            'pastorId' => (int)$user['id'],
        ], [
            'title' => 'Pending Appointments',
        ]);
    }

    private function requirePastor(bool $json = true): void
    {
        $user = $this->app->auth()->currentUser();
        if (!$user) {
            $json ? $this->json(['error' => 'Unauthorized'], 401) : $this->abort(401);
            exit;
        }
        if (!$this->hasPastorAccess($user)) {
            $json ? $this->json(['error' => 'Forbidden'], 403) : $this->abort(403);
            exit;
        }
    }

    /**
     * Handle count.
     * @return void
     */
    public function count(): void
    {
        $user = $this->requirePastorPage();
        $count = $this->schedule->pendingCount((int)$user['id']);
        $this->json(['count' => $count]);
    }

    private function requirePastorPage(): array
    {
        $user = $this->app->auth()->currentUser();
        if (!$user) {
            $this->redirect('/login?redirect=' . urlencode($this->request->uri()));
        }
        if (!$this->hasPastorAccess($user)) {
            $this->abort(403);
        }
        return $user;
    }

    private function hasPastorAccess(array $user): bool
    {
        $roles = array_map('strtolower', $this->app->auth()->getUserRoles((int)$user['id']));
        return in_array('pastor', $roles, true) || in_array('administrator', $roles, true);
    }

    private function buildTemplateData(array $appt): array
    {
        $status = strtolower($appt['status'] ?? '');
        $siteName = (string)$this->app->settings()->get('site_title', env('APP_NAME', 'My PHP Site'));
        $pastor = $this->app->auth()->currentUser();
        $requestedTime = $this->formatDateTime($appt['requested_time'] ?? '');
        $suggestedTime = $this->formatDateTime($appt['suggested_time'] ?? '');
        $data = [
            'requester_name' => $appt['requester_name'] ?? 'Friend',
            'pastor_name' => $pastor['username'] ?? 'Pastor',
            'topic' => $appt['topic'] ?? '',
            'requested_time' => $requestedTime,
            'original_time' => $requestedTime,
            'suggested_time' => $suggestedTime,
            'reply_message' => trim((string)($appt['reply_message'] ?? '')),
            'status_label' => ucfirst($status),
            'site_name' => $siteName,
            'accept_url' => '',
            'decline_url' => '',
        ];
        if ($status === 'suggested' && !empty($appt['requester_response_token'])) {
            $token = $appt['requester_response_token'];
            $acceptParams = http_build_query([
                'id' => $appt['id'],
                'token' => $token,
                'action' => 'accept',
            ], '', '&', PHP_QUERY_RFC3986);
            $declineParams = http_build_query([
                'id' => $appt['id'],
                'token' => $token,
                'action' => 'decline',
            ], '', '&', PHP_QUERY_RFC3986);
            $data['accept_url'] = $this->buildAbsoluteUrl('/pastor/appointment/respond?' . $acceptParams);
            $data['decline_url'] = $this->buildAbsoluteUrl('/pastor/appointment/respond?' . $declineParams);
        }
        return $data;
    }

    private function renderTemplate(string $template, array $data): string
    {
        return (string)preg_replace_callback('/{{\s*([\w_]+)\s*}}/', function ($matches) use ($data) {
            $key = strtolower($matches[1]);
            return $data[$key] ?? '';
        }, $template);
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
