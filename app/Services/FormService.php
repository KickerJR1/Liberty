<?php
/**
 * This file is part of the Liberty Baptist application.
 *
 * This code was generated with the help and grace of God.
 *
 * @package  App\\Services
 * @brief    Service class for FormService.
 */
namespace App\Services;

use App\Models\Form;
use App\Models\FormAcl;
use App\Models\FormField;
use App\Models\FormNotification;
use App\Models\FormPage;
use App\Models\FormSubmission;
use App\Models\FormSubmissionValue;
use PDO;
use RuntimeException;
use Throwable;

class FormService
{
    private PDO $pdo;
    private Form $forms;
    private FormPage $pages;
    private FormField $fields;
    private FormAcl $acl;
    private FormNotification $notifications;
    private FormSubmission $submissions;
    private FormSubmissionValue $submissionValues;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
        $this->forms = new Form($pdo);
        $this->pages = new FormPage($pdo);
        $this->fields = new FormField($pdo);
        $this->acl = new FormAcl($pdo);
        $this->notifications = new FormNotification($pdo);
        $this->submissions = new FormSubmission($pdo);
        $this->submissionValues = new FormSubmissionValue($pdo);
    }

    public function listForms(?string $status = null): array
    {
        return $this->forms->search($status);
    }

    /**
     * List published forms visible to a given user (or guest).
     */
    public function listVisible(?int $userId): array
    {
        if ($userId === null) {
            $stmt = $this->pdo->prepare("
                SELECT *
                FROM forms
                WHERE status = 'published' AND is_public = 1
                ORDER BY name
            ");
            $stmt->execute();
            return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
        }

        $sql = "
            SELECT DISTINCT f.*
            FROM forms f
            LEFT JOIN form_acl fa ON fa.form_id = f.id
            LEFT JOIN user_roles ur ON ur.role_id = fa.role_id AND ur.user_id = :uid
            WHERE f.status = 'published'
              AND (
                    f.is_public = 1
                 OR (f.require_login = 1 AND ur.user_id IS NOT NULL AND fa.permission IN ('view','submit','manage'))
              )
            ORDER BY f.name
        ";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute(['uid' => $userId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
    }

    public function get(int $id): ?array
    {
        $form = $this->forms->find($id);
        if (!$form) {
            return null;
        }

        return $this->loadDefinition($form);
    }

    public function getBySlug(string $slug): ?array
    {
        $form = $this->forms->findBySlug($slug);
        if (!$form) {
            return null;
        }

        return $this->loadDefinition($form);
    }

    public function create(array $definition): int
    {
        $formData = $definition['form'] ?? [];
        $this->prepareFormDefaults($formData);

        $this->pdo->beginTransaction();
        try {
            $formId = $this->forms->create($this->sanitizeForm($formData));
            $pageIds = $this->replacePagesAndFields($formId, $definition['pages'] ?? [], $definition['fields'] ?? []);
            $this->saveAcl($formId, $definition['acl'] ?? []);
            $this->saveNotifications($formId, $definition['notifications'] ?? []);

            $this->pdo->commit();
            return $formId;
        } catch (Throwable $e) {
            $this->pdo->rollBack();
            throw $e;
        }
    }

    public function update(int $formId, array $definition): bool
    {
        $form = $this->forms->find($formId);
        if (!$form) {
            throw new RuntimeException('Form not found.');
        }

        $formData = array_merge($form, $definition['form'] ?? []);
        $this->prepareFormDefaults($formData, false);

        $this->pdo->beginTransaction();
        try {
            $this->forms->update($formId, $this->sanitizeForm($formData));
            $this->replacePagesAndFields($formId, $definition['pages'] ?? [], $definition['fields'] ?? []);
            $this->saveAcl($formId, $definition['acl'] ?? []);
            $this->saveNotifications($formId, $definition['notifications'] ?? []);
            $this->pdo->commit();
            return true;
        } catch (Throwable $e) {
            $this->pdo->rollBack();
            throw $e;
        }
    }

    public function cloneForm(int $formId, int $userId): int
    {
        $definition = $this->get($formId);
        if (!$definition) {
            throw new RuntimeException('Form not found.');
        }

        $form = $definition['form'];
        $form['status'] = 'draft';
        $form['created_by'] = $userId;
        $form['updated_by'] = $userId;
        $form['name'] = ($form['name'] ?? 'Form') . ' (Copy)';
        $form['slug'] = $this->uniqueSlug($form['slug'] . '-copy');
        $form['uuid'] = $this->generateUuid();

        $definition['form'] = $form;

        return $this->create($definition);
    }

    public function archive(int $formId, int $userId): void
    {
        $this->forms->update($formId, [
            'status' => 'archived',
            'updated_by' => $userId,
        ]);
    }

    public function saveSubmission(int $formId, array $valuesByField, ?int $userId, ?string $ip, ?string $userAgent): array
    {
        $submissionUuid = $this->generateUuid();
        $payload = [
            'form_id' => $formId,
            'submission_uuid' => $submissionUuid,
            'submitted_at' => date('Y-m-d H:i:s'),
            'submitted_by' => $userId,
            'ip_address' => $ip,
            'user_agent' => $userAgent ? substr($userAgent, 0, 250) : null,
        ];

        $this->pdo->beginTransaction();
        try {
            $submissionId = $this->submissions->create($payload);
            $fields = $this->fields->fieldsForForm($formId);
            $fieldIdByName = [];
            foreach ($fields as $field) {
                $fieldIdByName[$field['field_name']] = (int)$field['id'];
            }

            foreach ($valuesByField as $name => $value) {
                $this->submissionValues->create([
                    'submission_id' => $submissionId,
                    'field_id' => $fieldIdByName[$name] ?? null,
                    'field_name' => $name,
                    'value' => is_array($value) ? json_encode($value) : (string)$value,
                ]);
            }

            $this->pdo->commit();
            return [
                'id' => $submissionId,
                'uuid' => $submissionUuid,
            ];
        } catch (Throwable $e) {
            $this->pdo->rollBack();
            throw $e;
        }
    }

    public function submissions(int $formId, int $limit = 50, int $offset = 0): array
    {
        $rows = $this->submissions->forForm($formId, $limit, $offset);
        $submissionIds = array_column($rows, 'id');
        $nameValues = [];
        if (!empty($submissionIds)) {
            $in = implode(',', array_fill(0, count($submissionIds), '?'));
            $nameFields = ['f_name', 'l_name', 'first_name', 'last_name', 'fname', 'lname'];
            $nfPlaceholders = implode(',', array_fill(0, count($nameFields), '?'));
            $stmtNames = $this->pdo->prepare("
                SELECT submission_id, field_name, value
                FROM form_submission_values
                WHERE submission_id IN ($in) AND field_name IN ($nfPlaceholders)
            ");
            $stmtNames->execute(array_merge($submissionIds, $nameFields));
            while ($n = $stmtNames->fetch(PDO::FETCH_ASSOC)) {
                $sid = (int)$n['submission_id'];
                $fname = strtolower($n['field_name']);
                $nameValues[$sid][$fname] = $n['value'];
            }
        }

        foreach ($rows as &$row) {
            $row['submitted_by_display'] = 'Unauthenticated';
            if (!empty($row['submitted_by'])) {
                $stmtUser = $this->pdo->prepare("SELECT username FROM users WHERE id = :id");
                $stmtUser->execute(['id' => $row['submitted_by']]);
                $username = $stmtUser->fetchColumn();
                $row['submitted_by_display'] = $username ?: ('User #' . $row['submitted_by']);
            }
            $sid = (int)$row['id'];
            if (isset($nameValues[$sid])) {
                $row['f_name'] = $nameValues[$sid]['f_name'] ?? $nameValues[$sid]['first_name'] ?? $nameValues[$sid]['fname'] ?? null;
                $row['l_name'] = $nameValues[$sid]['l_name'] ?? $nameValues[$sid]['last_name'] ?? $nameValues[$sid]['lname'] ?? null;
            }
        }
        unset($row);
        return $rows;
    }

    public function submissionDetail(int $submissionId): ?array
    {
        $submission = $this->submissions->find($submissionId);
        if (!$submission) {
            return null;
        }

        $submission['submitted_by_display'] = 'Unauthenticated';
        if (!empty($submission['submitted_by'])) {
            $stmtUser = $this->pdo->prepare("SELECT username FROM users WHERE id = :id");
            $stmtUser->execute(['id' => $submission['submitted_by']]);
            $username = $stmtUser->fetchColumn();
            if ($username) {
                $submission['submitted_by_display'] = $username;
            } else {
                $submission['submitted_by_display'] = 'User #' . $submission['submitted_by'];
            }
        }

        $labelsById = [];
        $labelsByName = [];
        $fields = $this->fields->fieldsForForm((int)$submission['form_id']);
        foreach ($fields as $f) {
            if (!empty($f['id'])) {
                $labelsById[(int)$f['id']] = $f['label'] ?? '';
            }
            if (!empty($f['field_name'])) {
                $labelsByName[$f['field_name']] = $f['label'] ?? '';
            }
        }

        $stmt = $this->pdo->prepare("
            SELECT * FROM form_submission_values
            WHERE submission_id = :sid
            ORDER BY id ASC
        ");
        $stmt->execute(['sid' => $submissionId]);
        $values = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
        foreach ($values as &$val) {
            $label = '';
            if (!empty($val['field_id']) && isset($labelsById[(int)$val['field_id']])) {
                $label = $labelsById[(int)$val['field_id']];
            } elseif (!empty($val['field_name']) && isset($labelsByName[$val['field_name']])) {
                $label = $labelsByName[$val['field_name']];
            }
            if ($label === '' && !empty($val['field_name'])) {
                $label = ucwords(str_replace(['_', '-'], ' ', $val['field_name']));
            }
            $val['label'] = $label;
        }
        unset($val);

        return [
            'submission' => $submission,
            'values' => $values,
        ];
    }

    public function exportRows(int $formId): array
    {
        $rows = [];
        $subs = $this->submissions($formId, 100000, 0);
        foreach ($subs as $submission) {
            $stmt = $this->pdo->prepare("
                SELECT field_name, value
                FROM form_submission_values
                WHERE submission_id = :sid
            ");
            $stmt->execute(['sid' => $submission['id']]);
            $values = $stmt->fetchAll(PDO::FETCH_KEY_PAIR) ?: [];
            $rows[] = array_merge($submission, $values);
        }
        return $rows;
    }

    public function uniqueSlug(string $baseSlug, ?int $excludeId = null): string
    {
        $slug = $this->slugify($baseSlug);
        $candidate = $slug;
        $counter = 1;
        while ($this->slugExists($candidate, $excludeId)) {
            $candidate = $slug . '-' . $counter;
            $counter++;
        }
        return $candidate;
    }

    private function loadDefinition(array $form): array
    {
        $formId = (int)$form['id'];
        $pages = $this->pages->pagesForForm($formId);
        $fields = $this->fields->fieldsForForm($formId);
        $acl = $this->acl->permissionsForForm($formId);
        $notifications = $this->notifications->activeForForm($formId);

        $pageMap = [];
        foreach ($pages as $page) {
            $page['fields'] = [];
            $pageMap[$page['id']] = $page;
        }

        if (empty($pageMap)) {
            $pageMap[0] = [
                'id' => null,
                'form_id' => $formId,
                'page_number' => 1,
                'title' => $form['name'] ?? 'Page 1',
                'description' => '',
                'fields' => [],
            ];
        }

        foreach ($fields as $idx => $field) {
            $field['options'] = $this->decodeJson($field['options_json']);
            $field['validation_rules'] = $this->decodeJson($field['validation_rules_json']);
            $pageId = $field['page_id'] ?: (array_key_first($pageMap) ?: null);
            $field['page_number'] = isset($pageMap[$pageId]) ? ($pageMap[$pageId]['page_number'] ?? 1) : 1;
            $fields[$idx] = $field;

            if ($pageId && isset($pageMap[$pageId])) {
                $pageMap[$pageId]['fields'][] = $field;
            } else {
                $pageMap[0]['fields'][] = $field;
            }
        }

        usort($pageMap, fn($a, $b) => ($a['page_number'] ?? 0) <=> ($b['page_number'] ?? 0));

        return [
            'form' => $form,
            'pages' => array_values($pageMap),
            'fields' => $fields,
            'acl' => $acl,
            'notifications' => $notifications,
        ];
    }

    private function prepareFormDefaults(array &$data, bool $new = true): void
    {
        if ($new) {
            $data['uuid'] = $data['uuid'] ?? $this->generateUuid();
            $data['status'] = $data['status'] ?? 'draft';
        }

        $data['slug'] = $this->uniqueSlug($data['slug'] ?? ($data['name'] ?? 'form-' . time()), $data['id'] ?? null);
        $data['is_public'] = (int)($data['is_public'] ?? 0);
        $data['require_login'] = (int)($data['require_login'] ?? 0);
        $data['captcha_enabled'] = (int)($data['captcha_enabled'] ?? 0);
        $data['multi_page'] = (int)($data['multi_page'] ?? 0);
    }

    private function replacePagesAndFields(int $formId, array $pages, array $fields): array
    {
        $this->pdo->prepare("DELETE FROM form_fields WHERE form_id = :fid")->execute(['fid' => $formId]);
        $this->pdo->prepare("DELETE FROM form_pages WHERE form_id = :fid")->execute(['fid' => $formId]);

        if (empty($pages)) {
            $pages = [
                [
                    'page_number' => 1,
                    'title' => 'Page 1',
                    'description' => '',
                ],
            ];
        }

        $pageIdByNumber = [];
        foreach ($pages as $page) {
            $pageId = $this->pages->create([
                'form_id' => $formId,
                'page_number' => (int)($page['page_number'] ?? 1),
                'title' => $page['title'] ?? null,
                'description' => $page['description'] ?? null,
            ]);
            $pageIdByNumber[(int)($page['page_number'] ?? 1)] = $pageId;
        }

        foreach ($fields as $field) {
            $pageNumber = (int)($field['page_number'] ?? $field['page_id'] ?? 1);
            $pageId = $pageIdByNumber[$pageNumber] ?? null;

            $this->fields->create([
                'form_id' => $formId,
                'page_id' => $pageId,
                'field_name' => $field['field_name'] ?? ('field_' . uniqid()),
                'label' => $field['label'] ?? ($field['field_name'] ?? 'Field'),
                'type' => $field['type'] ?? 'text',
                'placeholder' => $field['placeholder'] ?? null,
                'help_text' => $field['help_text'] ?? null,
                'options_json' => $this->encodeJson($field['options'] ?? ($field['options_json'] ?? null)),
                'validation_rules_json' => $this->encodeJson($field['validation_rules'] ?? ($field['validation_rules_json'] ?? null)),
                'css_class' => $field['css_class'] ?? null,
                'order_index' => (int)($field['order_index'] ?? 0),
                'is_required' => (int)($field['is_required'] ?? 0),
            ]);
        }

        return $pageIdByNumber;
    }

    private function saveAcl(int $formId, array $permissions): void
    {
        $this->pdo->prepare("DELETE FROM form_acl WHERE form_id = :fid")->execute(['fid' => $formId]);
        foreach ($permissions as $entry) {
            if (empty($entry['role_id']) || empty($entry['permission'])) {
                continue;
            }
            $this->acl->create([
                'form_id' => $formId,
                'role_id' => (int)$entry['role_id'],
                'permission' => $entry['permission'],
            ]);
        }
    }

    private function saveNotifications(int $formId, array $notifications): void
    {
        $this->pdo->prepare("DELETE FROM form_notifications WHERE form_id = :fid")->execute(['fid' => $formId]);
        foreach ($notifications as $notification) {
            $subject = $notification['subject_template'] ?? $notification['subject'] ?? null;
            $body = $notification['body_template'] ?? $notification['body'] ?? null;
            if (!$subject || !$body) {
                continue;
            }

            $this->notifications->create([
                'form_id' => $formId,
                'recipient_email' => $notification['recipient_email'] ?? null,
                'role_id' => $notification['role_id'] ?? null,
                'field_value' => $notification['field_value'] ?? null,
                'subject_template' => $subject,
                'body_template' => $body,
                'is_active' => (int)($notification['is_active'] ?? 1),
            ]);
        }
    }

    private function sanitizeForm(array $form): array
    {
        $allowed = [
            'uuid', 'name', 'slug', 'description', 'status', 'is_public', 'require_login',
            'captcha_enabled', 'multi_page', 'theme', 'custom_css', 'created_by', 'updated_by',
        ];
        return array_intersect_key($form, array_flip($allowed));
    }

    private function slugExists(string $slug, ?int $excludeId = null): bool
    {
        $sql = "SELECT COUNT(*) FROM forms WHERE slug = :slug";
        $params = ['slug' => $slug];
        if ($excludeId) {
            $sql .= " AND id <> :id";
            $params['id'] = $excludeId;
        }
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        return (int)$stmt->fetchColumn() > 0;
    }

    private function slugify(string $text): string
    {
        $text = strtolower(trim($text));
        $text = preg_replace('#[^a-z0-9]+#', '-', $text);
        $text = trim($text, '-');
        return $text ?: 'form';
    }

    private function generateUuid(): string
    {
        $data = random_bytes(16);
        $data[6] = chr((ord($data[6]) & 0x0f) | 0x40);
        $data[8] = chr((ord($data[8]) & 0x3f) | 0x80);
        return vsprintf('%s%s-%s-%s-%s-%s%s%s', str_split(bin2hex($data), 4));
    }

    private function decodeJson($value)
    {
        if ($value === null || $value === '') {
            return [];
        }
        if (is_array($value)) {
            return $value;
        }
        $decoded = json_decode((string)$value, true);
        return is_array($decoded) ? $decoded : [];
    }

    private function encodeJson($value): ?string
    {
        if ($value === null) {
            return null;
        }
        return json_encode($value);
    }
}
