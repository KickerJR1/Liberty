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

use App\Core\Controller;
use App\Lib\Mailer;
use App\Services\StatsService;

/**
 * Controller for HomeController.
 */
class HomeController extends Controller
{
    /**
     * Handle index.
     * @return void
     */
    public function index(): void
    {
        $auth = $this->app->auth();
        $showStats = false;
        $stats = [
            'users' => 0,
            'pages' => 0,
            'roles' => 0,
            'active' => 0,
            'pending_requests' => 0,
        ];
        $contactErrors = [];
        $contactSuccess = '';
        $contactInput = [
            'first_name' => '',
            'last_name' => '',
            'email' => '',
            'phone' => '',
            'message' => '',
        ];

        if ($this->request->isPost() && $this->request->input('contact_form') === '1') {
            $this->validateCsrfToken();
            $contactInput = [
                'first_name' => trim((string)$this->request->input('first_name', '')),
                'last_name' => trim((string)$this->request->input('last_name', '')),
                'email' => trim((string)$this->request->input('email', '')),
                'phone' => trim((string)$this->request->input('phone', '')),
                'message' => trim((string)$this->request->input('message', '')),
            ];
            [$contactErrors, $contactSuccess] = $this->handleContactRequest($contactInput);
            if ($contactSuccess) {
                $contactInput = [
                    'first_name' => '',
                    'last_name' => '',
                    'email' => '',
                    'phone' => '',
                    'message' => '',
                ];
            }
        }

        $canEditAnnouncements = false;
        if ($auth->isAuthenticated()) {
            $user = $auth->currentUser();
            $roles = array_map('strtolower', $auth->getUserRoles($user['id']));
            $canEditAnnouncements = count(array_intersect($roles, ['administrator', 'elevated_role', 'pastor', 'secretary'])) > 0;
            if (in_array('administrator', $roles, true) || in_array('pastor', $roles, true)) {
                $statsHidden = !empty($_SESSION['hide_quick_stats']);
                $showStats = !$statsHidden;
                if ($showStats) {
                    $statsService = new StatsService($this->app->pdo(), $auth);
                    $stats = $statsService->quickStats();
                }
            }
        }

        $carouselSlides = $this->fetchCarouselSlides();
        $welcomeBlock = $this->fetchWelcomeBlock();
        $canEditPastor = $auth->canAccess('/admin/home-intro');

        $this->setPageEditor([
            'mode' => 'public',
            'editRoute' => '/admin/home-intro',
            'resource' => '/admin/home-intro',
            'label' => 'Edit Pastor Information',
            'placement' => 'manual',
        ]);

        $this->view('home/index', [
            'headline' => 'Welcome',
            'body' => 'This is your main page, now powered by the MVC stack.',
            'stats' => $stats,
            'showStats' => $showStats,
            'contactErrors' => $contactErrors,
            'contactSuccess' => $contactSuccess,
            'contactInput' => $contactInput,
            'carouselSlides' => $carouselSlides,
            'welcomeBlock' => $welcomeBlock,
            'isAuthenticated' => $auth->isAuthenticated(),
            'canEditAnnouncements' => $canEditAnnouncements,
            'canEditPastor' => $canEditPastor,
        ], [
            'title' => 'Home',
        ]);
    }

    private function handleContactRequest(array $input): array
    {
        $errors = [];
        $success = '';

        if ($input['first_name'] === '') {
            $errors[] = 'First name is required.';
        }
        if ($input['last_name'] === '') {
            $errors[] = 'Last name is required.';
        }
        if ($input['message'] === '') {
            $errors[] = 'Message is required.';
        }
        if ($input['email'] === '' && $input['phone'] === '') {
            $errors[] = 'Provide either an email or a phone number.';
        }
        if ($input['email'] !== '' && !filter_var($input['email'], FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'Please enter a valid email address.';
        }

        $recipients = $this->contactRecipients();
        if (empty($recipients)) {
            $errors[] = 'Unable to find Pastor or Secretary recipients.';
        }

        if (!empty($errors)) {
            return [$errors, $success];
        }

        $subject = 'Contact Us Request';
        $body = $this->contactEmailBody($input);
        $mailer = new Mailer($this->app->settings()->mailConfig());
        if ($mailer->send($recipients, $subject, $body, true)) {
            $success = 'Thank you! Your message has been sent.';
        } else {
            $errors[] = 'Unable to send your message right now. Please try again later.';
        }

        return [$errors, $success];
    }

    private function contactEmailBody(array $input): string
    {
        $fields = [
            'First Name' => $input['first_name'],
            'Last Name' => $input['last_name'],
            'Email' => $input['email'] ?: 'N/A',
            'Phone' => $input['phone'] ?: 'N/A',
            'Message' => nl2br(htmlspecialchars($input['message'], ENT_QUOTES, 'UTF-8')),
        ];

        $rows = '';
        foreach ($fields as $label => $value) {
            $rows .= sprintf('<p><strong>%s:</strong> %s</p>', htmlspecialchars($label), $value);
        }
        return $rows;
    }

    private function contactRecipients(): array
    {
        $stmt = $this->app->pdo()->prepare("
            SELECT DISTINCT u.email, u.username
            FROM users u
            JOIN user_roles ur ON ur.user_id = u.id
            JOIN roles r ON r.id = ur.role_id
            WHERE LOWER(r.name) IN ('pastor', 'secretary')
              AND u.email IS NOT NULL AND u.email <> ''
        ");
        $stmt->execute();
        $rows = $stmt->fetchAll(\PDO::FETCH_ASSOC);
        return array_map(static function ($row) {
            return [
                'email' => $row['email'],
                'name' => $row['username'],
            ];
        }, $rows);
    }

    private function fetchCarouselSlides(): array
    {
        try {
            $auth = $this->app->auth();
            $userId = (int)($auth->currentUser()['id'] ?? 0);
            $isGuest = !$auth->isAuthenticated() || $auth->hasRole($userId, 'Guest');
            $pdo = $this->app->pdo();
            if ($isGuest) {
                $stmt = $pdo->prepare("
                    SELECT * FROM home_carousel_slides
                    WHERE is_active IN (1,3)
                    ORDER BY sort_order ASC, id ASC
                ");
                $stmt->execute();
            } else {
                $stmt = $pdo->prepare("
                    SELECT * FROM home_carousel_slides
                    WHERE is_active IN (1,2)
                    ORDER BY sort_order ASC, id ASC
                ");
                $stmt->execute();
            }
            return $stmt->fetchAll(\PDO::FETCH_ASSOC) ?: [];
        } catch (\Throwable $e) {
            return [];
        }
    }

    private function fetchWelcomeBlock(): array
    {
        try {
            $stmt = $this->app->pdo()->query("SELECT * FROM home_intro_section WHERE id = 1 LIMIT 1");
            $row = $stmt->fetch(\PDO::FETCH_ASSOC);
        } catch (\Throwable $e) {
            $row = null;
        }

        if (!$row) {
            return [
                'body_text' => '',
                'left_image_path' => '/assets/images/banner/header-page4.jpg',
                'left_caption' => 'Dr. Keith Warren Ã‚Â· Pastor',
                'right_image_path' => '/assets/images/banner/header-home.jpg',
                'right_caption' => 'Rev. Dusty Dillman Ã‚Â· Youth Pastor',
            ];
        }
        return $row;
    }
}
