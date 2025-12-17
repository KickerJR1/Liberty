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
use App\Services\FormService;
use App\Support\AccessLevel;

/**
 * Controller for FormSubmissionController.
 */
class FormSubmissionController extends BaseController
{
    private FormService $forms;

    /**
     * Handle __construct.
     * @param App $app
     * @return mixed
     */
    public function __construct(App $app)
    {
        parent::__construct($app);
        $this->forms = new FormService($app->pdo());
    }

    /**
     * Handle listing.
     * @param int $formId
     * @return void
     */
    public function listing(int $formId): void
    {
        $this->requirePermission('admin/forms', AccessLevel::READ);
        $definition = $this->forms->get($formId);
        if (!$definition) {
            $this->abort(404, 'Form not found.');
        }

        $submissions = $this->forms->submissions($formId, 200, 0);
        $this->view('forms/submissions_list', [
            'form' => $definition['form'],
            'submissions' => $submissions,
        ], [
            'title' => 'Form Submissions',
        ]);
    }

    /**
     * Handle show.
     * @param int $submissionId
     * @return void
     */
    public function show(int $submissionId): void
    {
        $this->requirePermission('admin/forms', AccessLevel::READ);
        $detail = $this->forms->submissionDetail($submissionId);
        if (!$detail) {
            $this->abort(404, 'Submission not found.');
        }

        $this->view('forms/submission_view', [
            'submission' => $detail['submission'],
            'values' => $detail['values'],
        ], [
            'title' => 'Submission Detail',
        ]);
    }

    /**
     * Handle export.
     * @param int $formId
     * @return void
     */
    public function export(int $formId): void
    {
        $this->requirePermission('admin/forms', AccessLevel::READ);
        $form = $this->forms->get($formId)['form'] ?? null;
        $rows = $this->forms->exportRows($formId);
        if (empty($rows)) {
            $this->abort(404, 'No submissions to export.');
        }

        $filename = $this->buildFilename($form, 'csv');

        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="' . $filename . '"');

        $out = fopen('php://output', 'w');
        $headers = array_keys($rows[0]);
        fputcsv($out, $headers);
        foreach ($rows as $row) {
            fputcsv($out, array_values($row));
        }
        fclose($out);
        exit;
    }

    /**
     * Handle exportExcel.
     * @param int $formId
     * @return void
     */
    public function exportExcel(int $formId): void
    {
        $this->requirePermission('admin/forms', AccessLevel::READ);
        $form = $this->forms->get($formId)['form'] ?? null;
        $rows = $this->forms->exportRows($formId);
        if (empty($rows)) {
            $this->abort(404, 'No submissions to export.');
        }

        $filename = $this->buildFilename($form, 'xls');

        header('Content-Type: application/vnd.ms-excel; charset=utf-8');
        header('Content-Disposition: attachment; filename="' . $filename . '"');

        $out = fopen('php://output', 'w');
        $headers = array_keys($rows[0]);
        fputcsv($out, $headers, "\t");
        foreach ($rows as $row) {
            fputcsv($out, array_values($row), "\t");
        }
        fclose($out);
        exit;
    }

    private function buildFilename(?array $form, string $ext): string
    {
        $base = $form['name'] ?? ('form_' . ($form['id'] ?? 'export'));
        $slug = strtolower(trim(preg_replace('/[^a-zA-Z0-9]+/', '_', $base), '_'));
        if ($slug === '') {
            $slug = 'form_export';
        }
        return $slug . '_submissions.' . $ext;
    }

    private function requireManager(): void
    {
        $user = $this->app->auth()->currentUser();
        $allowedRoles = ['Administrator', 'Pastor', 'Secretary'];
        foreach ($allowedRoles as $role) {
            if ($user && $this->app->auth()->hasRole((int)$user['id'], $role)) {
                return;
            }
        }

        $this->abort(403, 'You do not have permission to manage forms.');
    }
}
