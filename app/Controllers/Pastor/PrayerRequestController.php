<?php
/**
 * This file is part of the Liberty Baptist application.
 *
 * PHP version 8
 *
 * @category Controller
 * @package  App\Controllers
 */
namespace App\Controllers\Pastor;

use App\Core\App;
use App\Core\Controller;
use App\Services\PrayerRequestService;

class PrayerRequestController extends Controller
{
    private PrayerRequestService $service;

    public function __construct(App $app)
    {
        parent::__construct($app);
        $this->service = new PrayerRequestService($app->pdo());
    }

    public function index(): void
    {
        // Allow any authenticated user to view and submit their prayer requests.
        if (!$this->app->auth()->isAuthenticated()) {
            $this->abort(403, 'You do not have permission to view this page.');
        }

        $pending = $this->service->pending();
        $acknowledged = $this->service->acknowledged();

        $this->view('pastor/prayer_requests/index', [
            'pendingRequests' => $pending,
            'acknowledgedRequests' => $acknowledged,
        ], [
            'title' => 'Prayer Requests',
            'isAdminPage' => true,
        ]);
    }

    public function acknowledge(int $id): void
    {
        $this->requirePastorOrAdmin();
        if (!$this->request->isPost()) {
            $this->redirect('/pastor/prayer-requests');
        }
        $this->validateCsrfToken();
        $user = $this->app->auth()->currentUser();
        if ($user) {
            $this->service->acknowledge($id, (int)$user['id']);
        }
        $this->redirect('/pastor/prayer-requests');
    }

    public function export(): void
    {
        if (!$this->app->auth()->isAuthenticated()) {
            $this->abort(403, 'You do not have permission to view this page.');
        }

        $scope = strtolower((string)$this->request->query('scope', 'active'));
        $format = strtolower((string)$this->request->query('format', 'csv'));

        $scope = in_array($scope, ['active', 'inactive', 'all'], true) ? $scope : 'active';
        $format = in_array($format, ['csv', 'txt'], true) ? $format : 'csv';

        $rows = $this->service->exportSet($scope);
        $filename = sprintf('prayer_requests_%s_%s.%s', $scope, date('Ymd'), $format);

        if ($format === 'csv') {
            header('Content-Type: text/csv');
            header('Content-Disposition: attachment; filename="' . $filename . '"');
            $out = fopen('php://output', 'w');
            fputcsv($out, ['Requester', 'Email', 'Phone', 'Date', 'Prayer Request']);
            foreach ($rows as $row) {
                fputcsv($out, [
                    $row['requester_name'] ?? '',
                    $row['requester_email'] ?? '',
                    $row['requester_phone'] ?? '',
                    $row['created_at'] ? date('Y-m-d', strtotime($row['created_at'])) : '',
                    $row['request_text'] ?? '',
                ]);
            }
            fclose($out);
            return;
        }

        header('Content-Type: text/plain');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        echo "Requester\tEmail\tPhone\tDate\tPrayer Request\n";
        foreach ($rows as $row) {
            $date = $row['created_at'] ? date('Y-m-d', strtotime($row['created_at'])) : '';
            echo ($row['requester_name'] ?? '') . "\t"
               . ($row['requester_email'] ?? '') . "\t"
               . ($row['requester_phone'] ?? '') . "\t"
               . $date . "\t"
               . ($row['request_text'] ?? '') . "\n";
        }
    }

    private function requirePastorOrAdmin(): void
    {
        $auth = $this->app->auth();
        $user = $auth->currentUser();
        if (!$user) {
            $this->abort(403, 'You do not have permission to view this page.');
        }
        $roles = array_map('strtolower', $auth->getUserRoles((int)$user['id']));
        if (!array_intersect($roles, ['pastor', 'administrator'])) {
            $this->abort(403, 'You do not have permission to view this page.');
        }
    }
}
