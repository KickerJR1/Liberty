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
use App\Core\Config;
use App\Lib\Mailer;
use App\Services\AdminLogger;
use App\Services\PasswordPolicyService;
use App\Services\UserPreferenceService;
use App\Services\StatsService;
use App\Support\PastorAppointmentTemplate;
/**
 * Controller for SettingsController.
 */
class SettingsController extends BaseController
{
    private const CARD_IDS = [
        'site_identity',
        'quick_stats',
        'authentication',
        'session',
        'pastor_appointment_templates',
        'page',
        'visibility',
        'mail_settings',
        'navbar_style',
        'timezone',
        'prayer_notifications',
        'news_defaults',
        'admin_email',
        'maintenance',
    ];
    private PasswordPolicyService $policy;
    private UserPreferenceService $preferences;
    protected AdminLogger $logger;
    /**
     * Handle __construct.
     * @param App $app
     * @return mixed
     */
    public function __construct(App $app)
    {
        parent::__construct($app);
        $this->requireAdminOrPastor();
        $this->policy = new PasswordPolicyService($app->settings());
        $this->preferences = new UserPreferenceService($app->pdo());
        $this->logger = new AdminLogger($app->pdo());
    }
    /**
     * Handle index.
     * @return void
     */
    public function index(): void
    {
        $error = '';
        $success = '';
        if ($this->request->isPost()) {
            $action = $this->request->input('action');
            if ($action === 'update_2fa') {
                $result = $this->updateTwoFactorMode();
            } elseif ($action === 'update_password') {
                $result = $this->updatePasswordPolicy();
            } elseif ($action === 'update_password_login') {
                $result = $this->updatePasswordLogin();
            } elseif ($action === 'update_mail') {
                $result = $this->updateMailSettings();
            } elseif ($action === 'update_session') {
                $result = $this->updateSessionTimeout();
            } elseif ($action === 'update_session_monitor') {
                $result = $this->updateSessionMonitor();
            } elseif ($action === 'update_mobile_remember') {
                $result = $this->updateMobileRemember();
            } elseif ($action === 'update_footer_content') {
                $result = $this->updateFooterContent();
            } elseif ($action === 'update_account_requests') {
                $result = $this->updateAccountRequests();
            } elseif ($action === 'update_site') {
                $result = $this->updateSiteIdentity();
            } elseif ($action === 'update_navbar_style') {
                $result = $this->updateNavbarStyle();
            } elseif ($action === 'update_ministry_display') {
                $result = $this->updateMinistryDisplaySettings();
            } elseif ($action === 'update_timezone') {
                $result = $this->updateTimezoneSetting();
            } elseif ($action === 'update_background_colors') {
                $result = $this->updateBackgroundColors();
            } elseif ($action === 'update_footer_links') {
                $result = $this->updateFooterLinks();
            } elseif ($action === 'force_password_reset') {
                $result = $this->forcePasswordResetAction();
            } elseif ($action === 'update_prayer_email') {
                $result = $this->updatePrayerRequestEmail();
            } elseif ($action === 'update_bible_app') {
                $result = $this->updateBibleAppSetting();
            } elseif ($action === 'update_photo_albums') {
                $result = $this->updatePhotoAlbumsSetting();
            } elseif ($action === 'update_news_defaults') {
                $result = $this->updateNewsDefaults();
            } elseif ($action === 'update_admin_email') {
                $result = $this->updateAdminEmail();
            } elseif ($action === 'update_site_buttons') {
                $result = $this->updateSiteButtons();
            } elseif ($action === 'update_pastor_appointment_templates') {
                $result = $this->updatePastorAppointmentTemplates();
            } elseif ($action === 'update_maintenance') {
                $result = $this->updateMaintenanceMode();
            } else {
                $result = ['error' => 'Unknown action.'];
            }
            $error = $result['error'] ?? '';
            $success = $result['success'] ?? '';
        }
        $force = (bool)$this->app->settings()->get('force_two_factor', false);
        $mode = strtolower((string)$this->app->settings()->get('two_factor_mode', 'off'));
        if ($force) {
            $mode = 'required';
        }
        $mail = $this->app->settings()->mailConfig();
        $sessionTimeoutMinutes = (int)$this->app->settings()->get('session_timeout_minutes', 30);
        if ($sessionTimeoutMinutes < 1) {
            $sessionTimeoutMinutes = 30;
        }
        $sessionTimeoutEnabled = (bool)$this->app->settings()->get('session_timeout_enabled', true);
        $loginRateLimitThreshold = (int)$this->app->settings()->get('login_rate_limit_threshold', 5);
        if ($loginRateLimitThreshold < 0) {
            $loginRateLimitThreshold = 0;
        }
        $maintenanceEnabled = (bool)$this->app->settings()->get('maintenance_enabled', false);
        $maintenanceAllowedIps = (string)$this->app->settings()->get('maintenance_allowed_ips', '');
        $sessionMonitorPollSeconds = (int)$this->app->settings()->get('session_monitor_poll_seconds', 30);
        if ($sessionMonitorPollSeconds < 10) {
            $sessionMonitorPollSeconds = 10;
        }
        if ($sessionMonitorPollSeconds > 300) {
            $sessionMonitorPollSeconds = 300;
        }
        $mobileRememberEnabled = (bool)$this->app->settings()->get('mobile_remember_enabled', false);
        $quickStats = [];
        if (empty($_SESSION['hide_quick_stats'])) {
            $statsService = new StatsService($this->app->pdo(), $this->app->auth());
            $quickStats = $statsService->quickStats();
        }
        $siteTitle = (string)$this->app->settings()->get('site_title', Config::get('app.name', 'My PHP Site'));
        $siteFont = (string)$this->app->settings()->get('site_title_font', 'inherit');
        $siteFontSize = (int)$this->app->settings()->get('site_title_size', 20);
        $siteFontColor = (string)$this->app->settings()->get('site_title_color', '#000000');
        $siteFontBold = (bool)$this->app->settings()->get('site_title_bold', false);
        $siteFontItalic = (bool)$this->app->settings()->get('site_title_italic', false);
        $siteFontUnderline = (bool)$this->app->settings()->get('site_title_underline', false);
        $siteFontBold = (bool)$this->app->settings()->get('site_title_bold', false);
        $siteFontItalic = (bool)$this->app->settings()->get('site_title_italic', false);
        $siteFontUnderline = (bool)$this->app->settings()->get('site_title_underline', false);
        $requireAccountVerification = (bool)$this->app->settings()->get('require_account_verification', false);
        $httpsEnforced = (bool)$this->app->settings()->get('enforce_https_in_production', true);
        $isProduction = Config::get('app.env', 'production') === 'production';
        $navbarStyle = [
            'background_start' => (string)$this->app->settings()->get('navbar_background_start', '#0d6efd'),
            'background_end' => (string)$this->app->settings()->get('navbar_background_end', '#6610f2'),
            'use_gradient' => (bool)$this->app->settings()->get('navbar_use_gradient', true),
            'font_family' => (string)$this->app->settings()->get('navbar_font_family', 'inherit'),
            'font_color' => (string)$this->app->settings()->get('navbar_font_color', '#ffffff'),
            'font_size' => (int)$this->app->settings()->get('navbar_font_size', 14),
            'font_bold' => (bool)$this->app->settings()->get('navbar_font_bold', false),
            'font_italic' => (bool)$this->app->settings()->get('navbar_font_italic', false),
            'font_underline' => (bool)$this->app->settings()->get('navbar_font_underline', false),
            'hover_color' => (string)$this->app->settings()->get('navbar_hover_color', '#E0E0E0'),
            'active_color' => (string)$this->app->settings()->get('navbar_active_color', '#FFD700'),
            'menu_background' => (string)$this->app->settings()->get('navbar_menu_background', '#0d6efd'),
        ];
        $buttonStyle = [
            'background' => (string)$this->app->settings()->get('site_button_background', '#0d6efd'),
            'font_color' => (string)$this->app->settings()->get('site_button_font_color', '#ffffff'),
            'font_family' => (string)$this->app->settings()->get('site_button_font_family', 'inherit'),
            'font_size' => (int)$this->app->settings()->get('site_button_font_size', 14),
        ];
        $showLeadersPublic = (bool)$this->app->settings()->get('ministries_show_leaders_public', true);
        $currentTimezone = (string)$this->app->settings()->get('app_timezone', 'America/New_York');
        $timezoneOptions = \DateTimeZone::listIdentifiers();
        $adminBackgroundColor = (string)$this->app->settings()->get('admin_background_color', '#f4ebff');
        $mainBackgroundColor = (string)$this->app->settings()->get('main_background_color', '#ffffff');
        $prayerEmail = (string)$this->app->settings()->get('prayer_request_email', Config::get('app.prayer_request_email', ''));
        $footerFacebookUrl = (string)$this->app->settings()->get('footer_facebook_url', '');
        $footerText = (string)$this->app->settings()->get('footer_text', 'This is the footer');
        $newsDefaultImage = (string)$this->app->settings()->get('news_default_image', '/assets/img/news-default.png');
        $bibleEnabled = (bool)$this->app->settings()->get('bible_enabled', true);
        $photoAlbumsEnabled = (bool)$this->app->settings()->get('photo_albums_enabled', true);
        $appointmentEmailTemplates = PastorAppointmentTemplate::resolve(
            $this->app->settings()->get('pastor_appointment_email_templates', [])
        );
        $adminEmail = (string)$this->app->settings()->get('admin_email', '');
        $cardOrder = $this->resolveCardOrder(!empty($quickStats));
        $this->view('admin/settings/index', [
            'mode' => $mode,
            'forceTwoFactor' => $force,
            'passwordLoginEnabled' => (bool)$this->app->settings()->get('enable_password_login', true),
            'loginRateLimitThreshold' => $loginRateLimitThreshold,
            'mail' => $mail,
            'policy' => $this->policy->getPolicy(),
            'sessionTimeoutMinutes' => $sessionTimeoutMinutes,
            'sessionTimeoutEnabled' => $sessionTimeoutEnabled,
            'sessionMonitorPollSeconds' => $sessionMonitorPollSeconds,
            'mobileRememberEnabled' => $mobileRememberEnabled,
            'maintenanceEnabled' => $maintenanceEnabled,
            'maintenanceAllowedIps' => $maintenanceAllowedIps,
            'footerText' => $footerText,
            'newsDefaultImage' => $newsDefaultImage,
            'quickStats' => $quickStats,
            'siteTitle' => $siteTitle,
            'siteFont' => $siteFont,
            'siteFontSize' => $siteFontSize,
            'siteFontColor' => $siteFontColor,
            'siteFontBold' => $siteFontBold,
            'siteFontItalic' => $siteFontItalic,
            'siteFontUnderline' => $siteFontUnderline,
            'requireAccountVerification' => $requireAccountVerification,
            'httpsEnforced' => $httpsEnforced,
            'isProductionEnv' => $isProduction,
            'navbarStyle' => $navbarStyle,
            'showLeadersPublic' => $showLeadersPublic,
            'currentTimezone' => $currentTimezone,
            'timezoneOptions' => $timezoneOptions,
            'adminBackgroundColor' => $adminBackgroundColor,
            'mainBackgroundColor' => $mainBackgroundColor,
            'footerFacebookUrl' => $footerFacebookUrl,
            'prayerRequestEmail' => $prayerEmail,
            'bibleEnabled' => $bibleEnabled,
            'photoAlbumsEnabled' => $photoAlbumsEnabled,
            'appointmentEmailTemplates' => $appointmentEmailTemplates,
            'adminEmail' => $adminEmail,
            'webSafeFonts' => $this->webSafeFonts(),
            'settingsCardOrder' => $cardOrder,
            'resettableUsers' => $this->loadResettableUsers(),
            'buttonStyle' => $buttonStyle,
            'error' => $error,
            'success' => $success,
        ], [
            'title' => 'Site Settings',
        ]);
    }
    private function updateTwoFactorMode(): array
    {
        $force = (int)$this->request->input('force_two_factor', 0) === 1;
        $value = strtolower($this->request->input('mode', 'off'));
        if (!in_array($value, ['off', 'optional', 'required'], true)) {
            $value = 'off';
        }
        if ($force) {
            $value = 'required';
        }
        $this->app->settings()->set('force_two_factor', $force);
        $this->app->settings()->set('two_factor_mode', $value);
        $this->logger->log($this->app->auth()->currentUser()['username'] ?? 'system', "Updated 2FA mode to {$value} (force=" . ($force ? 'yes' : 'no') . ")");
        return ['success' => 'Two-factor settings updated.'];
    }
    private function updatePasswordPolicy(): array
    {
        try {
            $this->policy->savePolicy($this->request->input('policy', []));
            $this->logger->log($this->app->auth()->currentUser()['username'] ?? 'system', 'Updated password policy.');
            return ['success' => 'Password policy saved.'];
        } catch (\Throwable $e) {
            return ['error' => 'Unable to save password policy: ' . $e->getMessage()];
        }
    }

    private function updateAdminEmail(): array
    {
        $email = trim((string)$this->request->input('admin_email', ''));
        if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return ['error' => 'Please enter a valid email address.'];
        }
        try {
            $this->app->settings()->set('admin_email', $email);
            // Read back to ensure persistence succeeded.
            $stored = (string)$this->app->settings()->get('admin_email', '');
            if ($stored !== $email) {
                return ['error' => 'Unable to save the administrative email. Please try again.'];
            }
            $this->logger->log($this->app->auth()->currentUser()['username'] ?? 'system', 'Updated administrative email.');
            return ['success' => 'Administrative email updated.'];
        } catch (\Throwable $e) {
            return ['error' => 'Unable to save the administrative email: ' . $e->getMessage()];
        }
    }

    private function updateSiteButtons(): array
    {
        $bg = (string)$this->request->input('button_background', '#0d6efd');
        $fontColor = (string)$this->request->input('button_font_color', '#ffffff');
        $fontFamily = (string)$this->request->input('button_font_family', 'inherit');
        $fontSize = (int)$this->request->input('button_font_size', 14);
        if ($fontSize < 10) {
            $fontSize = 10;
        }
        if ($fontSize > 48) {
            $fontSize = 48;
        }
        $this->app->settings()->set('site_button_background', $bg);
        $this->app->settings()->set('site_button_font_color', $fontColor);
        $this->app->settings()->set('site_button_font_family', $fontFamily);
        $this->app->settings()->set('site_button_font_size', $fontSize);
        $this->logger->log($this->app->auth()->currentUser()['username'] ?? 'system', 'Updated site button styles.');
        return ['success' => 'Button styles saved.'];
    }
    private function updatePasswordLogin(): array
    {
        $enabled = (int)$this->request->input('enable_login', 0) === 1;
        $this->app->settings()->set('enable_password_login', $enabled);
        $threshold = (int)$this->request->input('login_rate_limit_threshold', 5);
        if ($threshold < 0) {
            $threshold = 0;
        }
        if ($threshold > 50) {
            $threshold = 50;
        }
        $this->app->settings()->set('login_rate_limit_threshold', $threshold);
        $message = sprintf(
            'Updated username/password login setting (enabled: %s, rate limit threshold: %d).',
            $enabled ? 'yes' : 'no',
            $threshold
        );
        $this->logger->log($this->app->auth()->currentUser()['username'] ?? 'system', $message);
        return ['success' => 'Username/password login and rate limiting settings updated.'];
    }
    private function updateMailSettings(): array
    {
        $data = [
            'host' => trim($this->request->input('mail_host', '')),
            'port' => (int)$this->request->input('mail_port', 587),
            'encryption' => strtolower(trim($this->request->input('mail_encryption', ''))),
            'username' => trim($this->request->input('mail_username', '')),
            'password' => $this->request->input('mail_password', ''),
            'from_email' => trim($this->request->input('mail_from_email', '')),
            'from_name' => trim($this->request->input('mail_from_name', '')),
            'auth' => (int)$this->request->input('mail_auth', 1) === 1,
            'debug' => (int)$this->request->input('mail_debug', 0),
        ];
        if ($data['host'] === '') {
            return ['error' => 'SMTP host is required.'];
        }
        if ($data['port'] <= 0) {
            return ['error' => 'SMTP port must be greater than zero.'];
        }
        if ($data['from_email'] === '' || !filter_var($data['from_email'], FILTER_VALIDATE_EMAIL)) {
            return ['error' => 'A valid From Email is required.'];
        }
        if ($data['from_name'] === '') {
            $data['from_name'] = Config::get('mail.from_name', Config::get('app.name', 'My PHP Site'));
        }
        $allowedEncryption = ['', 'tls', 'ssl'];
        if (!in_array($data['encryption'], $allowedEncryption, true)) {
            $data['encryption'] = '';
        }
        $this->app->settings()->set('mail_settings', $data);
        $this->logger->log($this->app->auth()->currentUser()['username'] ?? 'system', 'Updated mail settings.');
        return ['success' => 'Mail settings updated successfully.'];
    }

    /**
     * Handle testMail.
     * @return void
     */
    public function testMail(): void
    {
        if (!$this->request->isPost()) {
            $this->json(['error' => 'Invalid request method.'], 405);
            return;
        }

        $input = json_decode($this->request->rawBody(), true);
        if (!is_array($input)) {
            $this->json(['error' => 'Invalid payload.'], 400);
            return;
        }

        $data = [
            'host' => trim($input['mail_host'] ?? ''),
            'port' => (int)($input['mail_port'] ?? 587),
            'encryption' => strtolower(trim($input['mail_encryption'] ?? '')),
            'username' => trim($input['mail_username'] ?? ''),
            'password' => $input['mail_password'] ?? '',
            'from_email' => trim($input['mail_from_email'] ?? ''),
            'from_name' => trim($input['mail_from_name'] ?? ''),
            'auth' => !empty($input['mail_auth']),
            'debug' => 0,
        ];

        $validation = $this->validateMailConfig($data);
        if ($validation !== true) {
            $this->json(['error' => $validation], 422);
            return;
        }

        $mailer = new Mailer($data);
        $body = 'You have successfully tested your email setup on the website.';
        $sent = $mailer->send(
            ['email' => $data['from_email'], 'name' => $data['from_name']],
            'Email Test',
            nl2br($body),
            true
        );

        if ($sent) {
            $this->json(['status' => 'ok']);
        } else {
            $this->json(['error' => 'Unable to send test email. Check SMTP credentials.'], 500);
        }
    }

    private function validateMailConfig(array &$data)
    {
        if ($data['host'] === '') {
            return 'SMTP host is required.';
        }
        if ($data['port'] <= 0) {
            return 'SMTP port must be greater than zero.';
        }
        $allowedEncryption = ['', 'tls', 'ssl'];
        if (!in_array($data['encryption'], $allowedEncryption, true)) {
            $data['encryption'] = '';
        }
        if ($data['from_email'] === '' || !filter_var($data['from_email'], FILTER_VALIDATE_EMAIL)) {
            return 'A valid From Email is required.';
        }
        if ($data['from_name'] === '') {
            $data['from_name'] = Config::get('mail.from_name', Config::get('app.name', 'My PHP Site'));
        }
        return true;
    }
    private function updateSessionTimeout(): array
    {
        $enabled = (int)$this->request->input('session_timeout_enabled', 0) === 1;
        $minutes = (int)$this->request->input('session_timeout_minutes', 30);
        if ($enabled) {
            if ($minutes < 1) {
                return ['error' => 'Session timeout must be at least 1 minute.'];
            }
            if ($minutes > 1440) {
                return ['error' => 'Session timeout cannot be longer than 24 hours.'];
            }
        } else {
            if ($minutes < 1) {
                $minutes = 30;
            }
        }
        $this->app->settings()->set('session_timeout_enabled', $enabled);
        $this->app->settings()->set('session_timeout_minutes', $minutes);
        $status = $enabled ? "{$minutes} minutes" : 'disabled';
        $this->logger->log($this->app->auth()->currentUser()['username'] ?? 'system', "Updated session timeout to {$status}.");
        return ['success' => 'Session timeout settings updated successfully.'];
    }

    private function updateSessionMonitor(): array
    {
        $seconds = (int)$this->request->input('session_monitor_poll_seconds', 30);
        if ($seconds < 10) {
            return ['error' => 'Polling interval must be at least 10 seconds.'];
        }
        if ($seconds > 300) {
            return ['error' => 'Polling interval cannot exceed 300 seconds.'];
        }
        $this->app->settings()->set('session_monitor_poll_seconds', $seconds);
        $this->logger->log($this->app->auth()->currentUser()['username'] ?? 'system', "Updated session monitor poll interval to {$seconds}s.");
        return ['success' => 'Session monitor refresh interval updated.'];
    }

    private function updateMaintenanceMode(): array
    {
        $enabled = (int)$this->request->input('maintenance_enabled', 0) === 1;
        $raw = (string)$this->request->input('maintenance_allowed_ips', '');
        $entries = array_filter(array_map('trim', preg_split('/[,\s]+/', $raw)));
        $allowed = [];
        $invalid = [];
        foreach ($entries as $ip) {
            if (filter_var($ip, FILTER_VALIDATE_IP)) {
                $allowed[] = $ip;
            } else {
                $invalid[] = $ip;
            }
        }

        $currentIp = $_SERVER['REMOTE_ADDR'] ?? '';
        if ($enabled && $currentIp && filter_var($currentIp, FILTER_VALIDATE_IP)) {
            $allowed[] = $currentIp;
        }

        if (!empty($invalid)) {
            return ['error' => 'Invalid IP address(es): ' . implode(', ', $invalid) . '.'];
        }

        $allowed = array_values(array_unique($allowed));
        if ($enabled && count($allowed) === 0) {
            return ['error' => 'Enter at least one valid IP address before enabling maintenance mode.'];
        }

        $allowedString = implode("\n", $allowed);
        $this->app->settings()->set('maintenance_enabled', $enabled);
        $this->app->settings()->set('maintenance_allowed_ips', $allowedString);

        $username = $this->app->auth()->currentUser()['username'] ?? 'system';
        $state = $enabled ? 'enabled' : 'disabled';
        $this->logger->log($username, sprintf('Maintenance mode %s (allowed IPs: %s)', $state, $allowedString ?: 'none'));

        return ['success' => $enabled
            ? 'Maintenance mode enabled. Only allowed IPs can access the full site.'
            : 'Maintenance mode disabled. The site is available to everyone.'];
    }

    private function updateFooterContent(): array
    {
        $text = trim((string)$this->request->input('footer_text', ''));
        if (strlen($text) > 500) {
            return ['error' => 'Footer text must be 500 characters or fewer.'];
        }
        if ($text === '') {
            $text = 'This is the footer';
        }
        $this->app->settings()->set('footer_text', $text);
        $this->logger->log($this->app->auth()->currentUser()['username'] ?? 'system', 'Updated footer text block.');
        return ['success' => 'Footer text updated.'];
    }

    private function updateMobileRemember(): array
    {
        $enable = (int)$this->request->input('mobile_remember_enabled', 0) === 1;
        $this->app->settings()->set('mobile_remember_enabled', $enable);
        if (!$enable) {
            try {
                $this->app->pdo()->exec('DELETE FROM user_remember_tokens');
            } catch (\Throwable $ignored) {
            }
        }
        $this->logger->log($this->app->auth()->currentUser()['username'] ?? 'system', 'Mobile remember-me ' . ($enable ? 'enabled' : 'disabled') . '.');
        return ['success' => 'Mobile remember-me setting updated.'];
    }

    private function updateNewsDefaults(): array
    {
        try {
            [$path, $error] = $this->handleNewsDefaultUpload();
            if ($error) {
                return ['error' => $error];
            }
            if ($path === null) {
                // No file uploaded; keep current setting.
                $path = (string)$this->app->settings()->get('news_default_image', '/assets/img/news-default.png');
            }
            $this->app->settings()->set('news_default_image', $path);
            $this->logger->log($this->app->auth()->currentUser()['username'] ?? 'system', 'Updated news default image.');
            return ['success' => 'News default image saved.'];
        } catch (\Throwable $e) {
            $this->logNewsUploadDebug([
                'step' => 'exception',
                'message' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);
            return ['error' => 'Unable to save the news default image right now. Please try again.'];
        }
    }

    private function updatePastorAppointmentTemplates(): array
    {
        $submitted = $this->request->input('templates', []);
        $templates = PastorAppointmentTemplate::sanitizeInput(is_array($submitted) ? $submitted : []);
        $this->app->settings()->set('pastor_appointment_email_templates', $templates);
        $this->logger->log($this->app->auth()->currentUser()['username'] ?? 'system', 'Updated pastor appointment email templates.');
        return ['success' => 'Pastor appointment email templates saved.'];
    }

    private function handleNewsDefaultUpload(): array
    {
        $file = $this->request->file('news_default_image');
        $this->logNewsUploadDebug([
            'step' => 'start',
            'file' => $file,
            'ini_max_filesize' => ini_get('upload_max_filesize'),
            'ini_post_max_size' => ini_get('post_max_size'),
            'tmp_dir' => sys_get_temp_dir(),
        ]);
        $hasFile = $file && (($file['error'] ?? \UPLOAD_ERR_NO_FILE) !== \UPLOAD_ERR_NO_FILE);
        if (!$hasFile) {
            return [null, null];
        }
        $uploadError = ($file['error'] ?? \UPLOAD_ERR_OK);
        if ($uploadError !== \UPLOAD_ERR_OK) {
            $messages = [
                \UPLOAD_ERR_INI_SIZE => 'The uploaded file exceeds the server limit.',
                \UPLOAD_ERR_FORM_SIZE => 'The uploaded file exceeds the form limit.',
                \UPLOAD_ERR_PARTIAL => 'The file was only partially uploaded.',
                \UPLOAD_ERR_NO_FILE => 'No file was uploaded.',
                \UPLOAD_ERR_NO_TMP_DIR => 'Missing a temporary folder on the server.',
                \UPLOAD_ERR_CANT_WRITE => 'Failed to write the file to disk.',
                \UPLOAD_ERR_EXTENSION => 'A PHP extension stopped the file upload.',
            ];
            $this->logNewsUploadDebug(['step' => 'upload_error', 'code' => $uploadError, 'message' => $messages[$uploadError] ?? null]);
            return [null, $messages[$uploadError] ?? 'Upload failed; please try a different image.'];
        }
        $tmp = $file['tmp_name'] ?? '';
        if (!is_uploaded_file($tmp ?? '') && !is_file($tmp)) {
            $this->logNewsUploadDebug(['step' => 'tmp_missing', 'tmp' => $tmp]);
            return [null, 'Uploaded file is invalid or missing (tmp file not found).'];
        }
        if (($file['size'] ?? 0) > 5 * 1024 * 1024) {
            return [null, 'Image must be 5MB or smaller.'];
        }
        $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        if (!in_array($ext, ['jpg','jpeg','png','gif','webp'], true)) {
            return [null, 'Unsupported image type. Use JPG, PNG, GIF, or WEBP.'];
        }
        $mime = @mime_content_type($file['tmp_name']);
        $allowedMime = ['image/jpeg','image/png','image/gif','image/webp'];
        if ($mime && !in_array($mime, $allowedMime, true)) {
            return [null, 'Unsupported image type. Use JPG, PNG, GIF, or WEBP.'];
        }
        if (@getimagesize($file['tmp_name']) === false) {
            return [null, 'The uploaded file is not a valid image.'];
        }

        $targetDir = \function_exists('public_path') ? \public_path('uploads/news') : (base_path('public') . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR . 'news');
        if (!is_dir($targetDir) && !mkdir($targetDir, 0775, true) && !is_dir($targetDir)) {
            $this->logNewsUploadDebug(['step' => 'mkdir_failed', 'targetDir' => $targetDir]);
            return [null, 'Unable to create upload directory.'];
        }
        if (!is_writable($targetDir)) {
            $this->logNewsUploadDebug(['step' => 'not_writable', 'targetDir' => $targetDir]);
            return [null, 'Upload directory is not writable. Please check permissions on /public/uploads/news.'];
        }
        $name = uniqid('news_default_', true) . '.' . $ext;
        $target = $targetDir . DIRECTORY_SEPARATOR . $name;
        $moved = move_uploaded_file($tmp, $target);
        if (!$moved && is_file($tmp)) {
            // Fallback for environments where move_uploaded_file may fail (e.g., dev servers)
            $moved = @rename($tmp, $target);
            if (!$moved) {
                $moved = @copy($tmp, $target);
                if ($moved) {
                    @unlink($tmp);
                }
            }
        }
        if ($moved) {
            $this->logNewsUploadDebug(['step' => 'success', 'target' => $target]);
            return ['/uploads/news/' . $name, null];
        }
        $this->logNewsUploadDebug(['step' => 'move_failed', 'tmp' => $tmp, 'target' => $target]);
        return [null, 'Unable to save the uploaded image. Please check folder permissions and free space.'];
    }

    private function logNewsUploadDebug(array $data): void
    {
        $line = '[' . date('Y-m-d H:i:s') . '] ' . json_encode($data);
        @file_put_contents(base_path('var/news_upload_debug.log'), $line . PHP_EOL, FILE_APPEND);
    }

    private function updateSiteIdentity(): array
    {
        $title = trim((string)$this->request->input('site_title', ''));
        $font = trim((string)$this->request->input('site_font', 'inherit'));
        $fontSize = (int)$this->request->input('site_font_size', 20);
        $color = trim((string)$this->request->input('site_font_color', '#000000'));
        $fontBold = (int)$this->request->input('site_font_bold', 0) === 1;
        $fontItalic = (int)$this->request->input('site_font_italic', 0) === 1;
        $fontUnderline = (int)$this->request->input('site_font_underline', 0) === 1;
        $enforceHttps = (int)$this->request->input('enforce_https', 0) === 1;
        if ($title === '') {
            return ['error' => 'Site title is required.'];
        }
        if (mb_strlen($title) > 100) {
            return ['error' => 'Site title must be 100 characters or fewer.'];
        }
        $allowedFonts = array_keys($this->webSafeFonts());
        if (!in_array($font, $allowedFonts, true)) {
            $font = 'inherit';
        }
        if ($fontSize < 10 || $fontSize > 72) {
            return ['error' => 'Font size must be between 10 and 72.'];
        }
        if (!preg_match('/^#[0-9A-Fa-f]{6}$/', $color)) {
            return ['error' => 'Font color must be a valid hex code.'];
        }
        $this->app->settings()->set('site_title', $title);
        $this->app->settings()->set('site_title_font', $font);
        $this->app->settings()->set('site_title_size', $fontSize);
        $this->app->settings()->set('site_title_color', strtoupper($color));
        $this->app->settings()->set('site_title_bold', $fontBold);
        $this->app->settings()->set('site_title_italic', $fontItalic);
        $this->app->settings()->set('site_title_underline', $fontUnderline);
        $this->app->settings()->set('enforce_https_in_production', $enforceHttps);

        $successMessage = 'Site identity updated successfully.';
        if (Config::get('app.env', 'production') === 'production') {
            $successMessage .= $enforceHttps
                ? ' HTTPS enforcement is enabled.'
                : ' HTTPS enforcement is disabled.';
        } else {
            $successMessage .= ' HTTPS enforcement changes will take effect when the environment is set to production.';
        }

        $this->logger->log(
            $this->app->auth()->currentUser()['username'] ?? 'system',
            'Updated site identity (HTTPS enforcement ' . ($enforceHttps ? 'enabled' : 'disabled') . ').'
        );
        return ['success' => $successMessage];
    }

    private function updateAccountRequests(): array
    {
        $requireVerification = (int)$this->request->input('require_account_verification', 0) === 1;
        $this->app->settings()->set('require_account_verification', $requireVerification);
        $message = $requireVerification
            ? 'Email verification is now required before admin review.'
            : 'Email verification for account requests has been disabled.';
        $this->logger->log($this->app->auth()->currentUser()['username'] ?? 'system', 'Updated account request verification setting: ' . ($requireVerification ? 'enabled' : 'disabled'));
        return ['success' => $message];
    }

    private function updateNavbarStyle(): array
    {
        $start = strtoupper(trim((string)$this->request->input('navbar_background_start', '#0D6EFD')));
        $end = strtoupper(trim((string)$this->request->input('navbar_background_end', '#6610F2')));
        $fontColor = strtoupper(trim((string)$this->request->input('navbar_font_color', '#FFFFFF')));
        $hoverColor = strtoupper(trim((string)$this->request->input('navbar_hover_color', '#E0E0E0')));
        $activeColor = strtoupper(trim((string)$this->request->input('navbar_active_color', '#FFD700')));
        $menuBackground = strtoupper(trim((string)$this->request->input('navbar_menu_background', $start)));
        $useGradient = (int)$this->request->input('navbar_use_gradient', 0) === 1;
        $font = trim((string)$this->request->input('navbar_font_family', 'inherit'));
        $fontSize = (int)$this->request->input('navbar_font_size', 14);
        $fontBold = (int)$this->request->input('navbar_font_bold', 0) === 1;
        $fontItalic = (int)$this->request->input('navbar_font_italic', 0) === 1;
        $fontUnderline = (int)$this->request->input('navbar_font_underline', 0) === 1;

        foreach ([
            ['Background (start)', $start],
            ['Background (end)', $end],
            ['Font color', $fontColor],
            ['Hover color', $hoverColor],
            ['Active color', $activeColor],
            ['Menu background', $menuBackground],
        ] as [$label, $value]) {
            if (!$this->isValidHexColor($value)) {
                return ['error' => "{$label} must be a valid HEX color (e.g., #3366FF)."];
            }
        }

        if ($fontSize < 8 || $fontSize > 48) {
            return ['error' => 'Font size should be between 8 and 48 pixels.'];
        }

        $allowedFonts = array_keys($this->webSafeFonts());
        if (!in_array($font, $allowedFonts, true)) {
            $font = 'inherit';
        }

        $this->app->settings()->set('navbar_background_start', $start);
        $this->app->settings()->set('navbar_background_end', $end);
        $this->app->settings()->set('navbar_use_gradient', $useGradient);
        $this->app->settings()->set('navbar_font_family', $font);
        $this->app->settings()->set('navbar_font_color', $fontColor);
        $this->app->settings()->set('navbar_font_size', $fontSize);
        $this->app->settings()->set('navbar_font_bold', $fontBold);
        $this->app->settings()->set('navbar_font_italic', $fontItalic);
        $this->app->settings()->set('navbar_font_underline', $fontUnderline);
        $this->app->settings()->set('navbar_hover_color', $hoverColor);
        $this->app->settings()->set('navbar_active_color', $activeColor);
        $this->app->settings()->set('navbar_menu_background', $menuBackground);

        $this->logger->log(
            $this->app->auth()->currentUser()['username'] ?? 'system',
            sprintf(
                'Updated navbar style (gradient: %s, font: %s, size: %d, bold: %s, italic: %s, underline: %s).',
                $useGradient ? 'on' : 'off',
                $font,
                $fontSize,
                $fontBold ? 'yes' : 'no',
                $fontItalic ? 'yes' : 'no',
                $fontUnderline ? 'yes' : 'no'
            )
        );

        return ['success' => 'Navbar style updated successfully.'];
    }

    private function updateMinistryDisplaySettings(): array
    {
        $show = (int)$this->request->input('show_leaders_public', 0) === 1;
        $this->app->settings()->set('ministries_show_leaders_public', $show ? 1 : 0);
        $this->logger->log(
            $this->app->auth()->currentUser()['username'] ?? 'system',
            'Updated ministry leader visibility to ' . ($show ? 'show' : 'hide') . ' for public users.'
        );
        return ['success' => 'Ministry visibility preference saved.'];
    }

    private function updateTimezoneSetting(): array
    {
        $timezone = trim((string)$this->request->input('app_timezone', 'America/New_York'));
        if (!in_array($timezone, \DateTimeZone::listIdentifiers(), true)) {
            return ['error' => 'Please select a valid timezone.'];
        }
        $this->app->settings()->set('app_timezone', $timezone);
        $this->logger->log($this->app->auth()->currentUser()['username'] ?? 'system', "Updated application timezone to {$timezone}.");
        return ['success' => 'Timezone updated. Changes apply to new events immediately.'];
    }

    private function updateBackgroundColors(): array
    {
        $adminColor = strtoupper(trim((string)$this->request->input('admin_background_color', '#f4ebff')));
        $mainColor = strtoupper(trim((string)$this->request->input('main_background_color', '#ffffff')));
        if (!$this->isValidHexColor($adminColor) || !$this->isValidHexColor($mainColor)) {
            return ['error' => 'Please choose valid HEX colors.'];
        }
        $this->app->settings()->set('admin_background_color', $adminColor);
        $this->app->settings()->set('main_background_color', $mainColor);
        $username = $this->app->auth()->currentUser()['username'] ?? 'system';
        $this->logger->log($username, sprintf('Updated background colors (admin: %s, main: %s).', $adminColor, $mainColor));
        return ['success' => 'Background colors updated.'];
    }

    private function updateFooterLinks(): array
    {
        $facebookUrl = trim((string)$this->request->input('footer_facebook_url', ''));
        if ($facebookUrl !== '' && !filter_var($facebookUrl, FILTER_VALIDATE_URL)) {
            return ['error' => 'Please provide a valid Facebook page URL or leave the field blank.'];
        }
        $this->app->settings()->set('footer_facebook_url', $facebookUrl);
        $username = $this->app->auth()->currentUser()['username'] ?? 'system';
        $action = $facebookUrl === '' ? 'cleared' : "updated to {$facebookUrl}";
        $this->logger->log($username, "Footer Facebook link {$action}.");
        return ['success' => 'Footer link saved.'];
    }

    private function updatePrayerRequestEmail(): array
    {
        $email = trim((string)$this->request->input('prayer_request_email', ''));
        if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return ['error' => 'Please provide a valid email address or leave the field blank.'];
        }
        $this->app->settings()->set('prayer_request_email', $email);
        $message = $email === '' ? 'Cleared prayer request notification email.' : "Updated prayer request notification email to {$email}.";
        $this->logger->log($this->app->auth()->currentUser()['username'] ?? 'system', $message);
        return ['success' => 'Prayer request notification email updated.'];
    }

    private function updateBibleAppSetting(): array
    {
        $enabled = (int)$this->request->input('bible_enabled', 0) === 1;
        $this->app->settings()->set('bible_enabled', $enabled);
        $msg = $enabled ? 'Bible app enabled.' : 'Bible app disabled.';
        $this->logger->log($this->app->auth()->currentUser()['username'] ?? 'system', $msg);
        return ['success' => $msg];
    }

    private function updatePhotoAlbumsSetting(): array
    {
        $enabled = (int)$this->request->input('photo_albums_enabled', 0) === 1;
        $this->app->settings()->set('photo_albums_enabled', $enabled);
        $msg = $enabled ? 'Photo albums enabled.' : 'Photo albums disabled.';
        $this->logger->log($this->app->auth()->currentUser()['username'] ?? 'system', $msg);
        return ['success' => $msg];
    }

    private function isValidHexColor(string $value): bool
    {
        return (bool)preg_match('/^#[0-9A-F]{6}$/i', $value);
    }

    private function requireAdminOrPastor(): void
    {
        $auth = $this->app->auth();
        $user = $auth->currentUser();
        if (!$user) {
            $this->abort(403);
        }
        $roles = array_map('strtolower', $auth->getUserRoles((int)$user['id']));
        if (!array_intersect($roles, ['administrator', 'pastor'])) {
            $this->abort(403, 'You do not have permission to manage settings.');
        }
    }

    /**
     * Handle saveLayout.
     * @return void
     */
    public function saveLayout(): void
    {
        if (!$this->request->isPost()) {
            $this->json(['error' => 'Invalid request method.'], 405);
            return;
        }
        $user = $this->app->auth()->currentUser();
        if (!$user) {
            $this->json(['error' => 'Unauthorized'], 401);
            return;
        }
        $payload = json_decode($this->request->rawBody(), true);
        if (!is_array($payload)) {
            $payload = [];
        }
        $order = $payload['order'] ?? [];
        if (!is_array($order)) {
            $order = [];
        }
        $allowed = self::CARD_IDS;
        $clean = [];
        foreach ($order as $item) {
            $item = preg_replace('/[^a-z0-9_]/i', '', (string)$item);
            if ($item && in_array($item, $allowed, true)) {
                $clean[] = $item;
            }
        }
        $clean = array_values(array_unique($clean));
        $this->preferences->set((int)$user['id'], 'settings_layout', $clean);
        $this->json(['status' => 'ok']);
    }
    private function resolveCardOrder(bool $hasQuickStats): array
    {
        $available = array_filter(self::CARD_IDS, function ($card) use ($hasQuickStats) {
            if ($card === 'quick_stats') {
                return $hasQuickStats;
            }
            return true;
        });
        $user = $this->app->auth()->currentUser();
        $preferred = [];
        if ($user) {
            $stored = $this->preferences->get((int)$user['id'], 'settings_layout', []);
            if (is_array($stored)) {
                $preferred = array_map('strval', $stored);
            }
        }
        return array_values(array_merge(
            array_intersect($preferred, $available),
            array_diff($available, $preferred)
        ));
    }

    private function forcePasswordResetAction(): array
    {
        $scope = (string)$this->request->input('scope', 'user');
        $intent = (string)$this->request->input('intent', 'force');
        $pdo = $this->app->pdo();
        $currentUserId = (int)($this->app->auth()->currentUser()['id'] ?? 0);

        if ($scope === 'user') {
            $userId = (int)$this->request->input('user_id', 0);
            if ($userId <= 0) {
                return ['error' => 'Select a user to manage.'];
            }
            $stmt = $pdo->prepare("SELECT id, username FROM users WHERE id = :id LIMIT 1");
            $stmt->execute(['id' => $userId]);
            $user = $stmt->fetch(\PDO::FETCH_ASSOC);
            if (!$user) {
                return ['error' => 'User not found.'];
            }
            $flag = ($intent === 'clear') ? 0 : 1;
            $pdo->prepare("UPDATE users SET force_password_reset = :flag WHERE id = :id")->execute([
                'flag' => $flag,
                'id' => $userId,
            ]);
            if ($userId === $currentUserId) {
                if ($flag === 1) {
                    $_SESSION['force_password_reset'] = true;
                } else {
                    $this->app->auth()->clearForcedPasswordReset();
                }
            }
            $actionVerb = $flag ? 'Forced password reset for' : 'Cleared password reset flag for';
            $this->logger->log($this->app->auth()->currentUser()['username'] ?? 'system', "{$actionVerb} user {$user['username']}.");
            return ['success' => $flag ? "{$user['username']} will need to reset their password on next login." : "{$user['username']}'s password reset requirement has been cleared."];
        }

        if ($scope === 'all') {
            $flag = ($intent === 'clear_all') ? 0 : 1;
            $stmt = $pdo->prepare("UPDATE users SET force_password_reset = :flag");
            $stmt->execute(['flag' => $flag]);
            if ($flag === 1) {
                $_SESSION['force_password_reset'] = true;
            } else {
                $this->app->auth()->clearForcedPasswordReset();
            }
            $message = $flag ? 'Forced password reset for all users.' : 'Cleared password reset flag for all users.';
            $this->logger->log($this->app->auth()->currentUser()['username'] ?? 'system', $message);
            return ['success' => $flag ? 'All users will be prompted to set a new password on their next login.' : 'All pending password reset requirements have been cleared.'];
        }

        return ['error' => 'Invalid password reset request.'];
    }

    private function loadResettableUsers(): array
    {
        $stmt = $this->app->pdo()->query("SELECT id, username, force_password_reset FROM users ORDER BY username ASC");
        return $stmt->fetchAll(\PDO::FETCH_ASSOC) ?: [];
    }

    private function webSafeFonts(): array
    {
        return [
            'inherit' => 'Default Theme Font',
            'Arial, sans-serif' => 'Arial',
            '"Helvetica Neue", Helvetica, Arial, sans-serif' => 'Helvetica Neue',
            '"Times New Roman", serif' => 'Times New Roman',
            'Georgia, serif' => 'Georgia',
            '"Courier New", monospace' => 'Courier New',
            'Tahoma, sans-serif' => 'Tahoma',
            '"Trebuchet MS", sans-serif' => 'Trebuchet MS',
            'Verdana, sans-serif' => 'Verdana',
            '"Lucida Console", monospace' => 'Lucida Console',
            '"Palatino Linotype", serif' => 'Palatino',
        ];
    }

}
