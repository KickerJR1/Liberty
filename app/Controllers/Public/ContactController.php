<?php
/**
 * This file is part of the Liberty Baptist application.
 *
 * PHP version 8
 *
 * @category Controller
 * @package  App\Controllers
 */
namespace App\Controllers\Public;

use App\Core\Controller;
use App\Lib\Mailer;
use PDO;

class ContactController extends Controller
{
    public function index(): void
    {
        $auth = $this->app->auth();
        if (!$auth->isAuthenticated()) {
            $this->redirect('/login?redirect=' . urlencode($this->request->uri()));
        }

        $this->view('contact/index', [
            'auth' => $auth,
            'groups' => $this->fetchGroups(),
            'users' => $this->fetchUsers(),
            'errors' => [],
            'success' => '',
            'input' => [],
        ], [
            'title' => 'Contact Us',
        ]);
    }

    public function send(): void
    {
        $auth = $this->app->auth();
        if (!$auth->isAuthenticated()) {
            $this->redirect('/login?redirect=' . urlencode($this->request->uri()));
        }

        $errors = [];
        $success = '';
        $input = $this->request->all();
        $currentUser = $auth->currentUser();
        $userId = (int)($currentUser['id'] ?? 0);

        $group = trim($this->request->input('group', ''));
        $recipients = array_filter(array_map('intval', (array)$this->request->input('recipients', [])));
        $subject = trim($this->request->input('subject', ''));
        $message = trim($this->request->input('message', ''));
        $isHtml = (int)$this->request->input('is_html', 1) === 1;

        if ($group === '' && empty($recipients)) {
            $errors[] = 'Select a group or at least one individual recipient.';
        }
        if ($subject === '') {
            $errors[] = 'Subject is required.';
        }
        if ($message === '') {
            $errors[] = 'Message is required.';
        }

        $users = $this->fetchUsers();
        $groupMap = $this->groupRecipients($group, $users);
        $selected = $this->filterRecipients($recipients, $users);
        $finalRecipients = array_merge($groupMap, $selected);
        if (empty($errors) && empty($finalRecipients)) {
            $errors[] = 'No valid recipients found.';
        }
        if (count($finalRecipients) > 100) {
            $errors[] = 'You can only send a message to 100 recipients at a time.';
        }

        if (empty($errors) && $this->rateLimitExceeded($userId)) {
            $errors[] = 'You have reached the hourly message limit. Please try again later.';
        }

        if (empty($errors)) {
            $config = $this->app->settings()->mailConfig();
            $mailer = new Mailer($config);
            $this->incrementRateLimit($userId);
            if ($mailer->send($finalRecipients, $subject, $message, $isHtml)) {
                $success = 'Your message has been sent.';
                $input = [];
            } else {
                $errors[] = 'Unable to send email at this time.';
            }
        }

        $this->view('contact/index', [
            'auth' => $auth,
            'groups' => $this->fetchGroups(),
            'users' => $users,
            'errors' => $errors,
            'success' => $success,
            'input' => $input,
        ], [
            'title' => 'Contact Us',
        ]);
    }

    private function fetchGroups(): array
    {
        return [
            'all_users' => 'All Users',
            'admins' => 'Administrators',
        ];
    }

    private function fetchUsers(): array
    {
        $stmt = $this->app->pdo()->prepare("SELECT id, username, email FROM users WHERE email IS NOT NULL AND email <> '' ORDER BY username");
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    private function groupRecipients(string $group, array $users): array
    {
        if ($group === '') {
            return [];
        }

        if ($group === 'all_users') {
            return array_map(fn($user) => ['email' => $user['email'], 'name' => $user['username']], $users);
        }

        if ($group === 'admins') {
            $stmt = $this->app->pdo()->prepare("SELECT DISTINCT u.email, u.username
                FROM users u
                JOIN user_roles ur ON ur.user_id = u.id
                JOIN roles r ON r.id = ur.role_id
                WHERE LOWER(r.name) = 'administrator' AND u.email IS NOT NULL AND u.email <> ''");
            $stmt->execute();
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        }

        return [];
    }

    private function filterRecipients(array $ids, array $users): array
    {
        if (empty($ids)) {
            return [];
        }
        $map = [];
        $index = [];
        foreach ($users as $user) {
            $index[(int)$user['id']] = $user;
        }
        foreach ($ids as $id) {
            if (isset($index[$id])) {
                $map[] = ['email' => $index[$id]['email'], 'name' => $index[$id]['username']];
            }
        }
        return $map;
    }

    private function rateLimitExceeded(int $userId): bool
    {
        if ($userId <= 0) {
            return false;
        }

        $now = time();
        $record = $_SESSION['_contact_rate_limit'][$userId] ?? ['start' => $now, 'count' => 0];
        if ($now - $record['start'] > 3600) {
            $record = ['start' => $now, 'count' => 0];
        }
        $_SESSION['_contact_rate_limit'][$userId] = $record;

        return $record['count'] >= 5;
    }

    private function incrementRateLimit(int $userId): void
    {
        if ($userId <= 0) {
            return;
        }
        $now = time();
        $record = $_SESSION['_contact_rate_limit'][$userId] ?? ['start' => $now, 'count' => 0];
        if ($now - $record['start'] > 3600) {
            $record = ['start' => $now, 'count' => 0];
        }
        $record['count']++;
        $_SESSION['_contact_rate_limit'][$userId] = $record;
    }
}
