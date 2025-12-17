# Components & API Reference

This section summarizes the purpose, interfaces, and interactions for the key controllers, services, libraries, and utilities.  For brevity, similar controllers are grouped by domain; refer to the source for full implementation details.

## Contents
- [Core Controllers](#core-controllers)
- [Admin Controllers](#admin-controllers)
- [Pastor Controllers](#pastor-controllers)
- [Public/Member Controllers](#publicmember-controllers)
- [Services](#services)
- [Libraries & Support Classes](#libraries--support-classes)

---

## Core Controllers

| Controller | Purpose | Key Methods |
|------------|---------|-------------|
| `AuthController` | Handles login/logout, credential validation, remember-me for desktop/mobile. | `login()`, `logout()` – Accepts POSTed credentials, sets session tokens, redirects. |
| `HomeController` | Landing page content, typically static sections configured via CMS tables. | `index()` – Fetches featured content, carousels, etc. |
| `ProfileController` | Displays and updates user profile info. | `show()` – GET/POST for personal data, password, avatar. |
| `UserPreferenceController` | Manages appearance/accessibility preferences stored per user. | `edit()` – Reads/writes JSON preference blob. |
| `TwoFactorController` | User-facing 2FA setup/verification. | `setup()`, `verify()` – Uses OTP secrets, QR generation. |

These controllers rely on `Auth`, `SettingsService`, and specific services (e.g., `UserPreferenceService`) for persistence.

## Admin Controllers
(Non-exhaustive, derived from `routes/web.php`)

- **Dashboard/Data/Analytics Controllers** – Provide reporting views for admins (chart data, table exports).
- **SettingsController** – Large form handling site settings (mail, navbar, footer, etc.). Key methods include `index()`, `updateMailSettings()`, `updateNavbarStyle()`, etc. Uses `SettingsService`.
- **MenuController** – CRUD operations for menu entries (visible only to admins).
- **SessionMonitorController** – AJAX endpoints and pages for active sessions, tie into new session-lock features.
- **PastorOfficeHoursController** – Admin override pages for office hours, blockouts, overrides. Works with `PastorScheduleService`.
- **PastorCalendarController** – Admin calendar view layered atop the same service as the pastor dashboard.
- **PhotoLibraryController**, **HomeCarouselController**, **HomeIntroController** – Manage site assets.

Most admin controllers follow this pattern:
1. `index()` (GET) – Display list/form.
2. `store()/update()/delete()` – Validate input, call corresponding service, redirect with flash message.

## Pastor Controllers

| Controller | Functionality | Notes |
|------------|---------------|-------|
| `PastorAppointmentController` | Public-facing appointment request flow. | `index()`, `slots()`, `submit()`, `respond()` – uses `PastorScheduleService`, `NotificationService`, `Mailer`. |
| `PastorAppointmentAdminController` | Pastor-only tools for pending appointments, approvals, counts. | `pendingPage()`, `updateStatus()`, `count()` – AJAX endpoints and toasts. |
| `Admin\PastorCalendarController` | (Covered above) – monthly calendar with modal actions. | Interacts with views in `app/Views/admin/pastor/calendar.php`. |
| `Pastor\NewsController` | CRUD for News articles with WYSIWYG content. | Methods: `index`, `show`, `create`, `edit`, `delete`, `publish`, `unpublish`. Uses `NewsService`, `HtmlSanitizer`. |
| `Pastor\PrayerRequestController`, `Pastor\BibleAnalyticsController` | Additional pastoral tooling (prayer management, analytics). |

### Pastor Appointment Flow Example
```php
$controller = new PastorAppointmentController($app);
$controller->submit(); // Validates CSRF, checks slots via PastorScheduleService, inserts record, emails pastor.
```

Appointments stored in `pastor_appointments` table, with statuses (`pending`, `accepted`, etc.) and tokens for requester responses.

## Public/Member Controllers

- `RegistrationController` – Request Access workflow; writes to waiting table and notifies admins.
- `PrayerRequestController` – Public prayer submissions stored for review.
- `KeeperController` – Manage “Keepers of the House” rosters (volunteer schedules).
- `Public\ContactController` – Authenticated contact/email tool with groups and manual recipients. Now rate-limited and sanitized.

## Services

| Service | Purpose | Notable Methods |
|---------|---------|-----------------|
| `PastorScheduleService` | Central hub for office hours, overrides, blockouts, appointments, discovery of pastors. | `pastors()`, `weeklyHours()`, `availableSlots()`, `createAppointment()`, `updateStatus()`, `pendingCount()`. |
| `NewsService` | CRUD for `news_articles`. | `list()`, `findBySlug()`, `store()`, `update()`, `setPublished()`. |
| `NotificationService` | Persists notifications for users (e.g., new appointments). | `create()`, `unreadCount()`, `recent()`. |
| `NavigationService` | Builds menu tree based on roles/settings. | `menuTree()` – filters items, resolves URLs, prunes empty parents. |
| `SettingsService` | Abstraction for settings table (key/value). | `get($key, $default)` and lazily caches values. |
| `UserPreferenceService` | Storage of arbitrary JSON per user preference type. | `get($userId, $key)`, `set()`. |
| `PastorScheduleService` (detailed above) – also handles `findByResponseToken()`, `recordRequesterDecision()` for the propose/accept flow. |

### Example
```php
$schedule = new PastorScheduleService($app->pdo());
$slots = $schedule->availableSlots($pastorId, '2025-12-01');
$schedule->createAppointment($userId, $pastorId, $topic, '2025-12-05', '13:30');
```

## Libraries & Support Classes

| Class | Description |
|-------|-------------|
| `App\Lib\Mailer` | Thin wrapper around PHPMailer; supports HTML/text sending, logging. |
| `App\Support\HtmlSanitizer` | lightweight DOM-based sanitizer used to clean WYSIWYG content before storage/render. |
| `App\Core\Config` | Loads `config/*.php` arrays and provides `Config::get('app.name')`. |
| `App\Core\Database` | Returns PDO connection configured from `config/database.php`. |
| `App\Core\Auth` | Session-based authentication, handles login state, role checks, remember tokens. |
| `App\Core\Request` | Provides `input()`, `query()`, `file()`, `method()`, `uri()`. |
| `App\Core\ErrorHandler` | Global exception handler; logs to DB and renders friendly pages. |

---

See [architecture.md](architecture.md) for broader context and [howto.md](howto.md) for implementation steps.
