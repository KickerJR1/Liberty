# File Roadmap

This list summarizes the major files/directories and their responsibilities.

## Root Level

| Path | Description |
|------|-------------|
| `composer.json` | Composer dependency manifest (autoload definition, libraries). |
| `routes/web.php` | Central route table mapping URIs to controller actions. |
| `public/index.php` | Front controller bootstrapping the App and dispatching requests. |
| `config/*.php` | Static configuration (app metadata, database credentials, mail defaults). |
| `logs/` | Plaintext log files (access/error) for quick inspection. |
| `DOCUMENTATION/` | Markdown documentation (design doc, security audit, test plans). |

## `app/` Subdirectories

- **Controllers/**
  - `Admin/*Controller.php` – Back-office modules (settings, menu, analytics, etc.).
  - `Pastor/*Controller.php` – Pastor tools (news, prayer, Bible analytics).
  - `Public/ContactController.php` – Authenticated contact form utility.
  - `PastorAppointmentController.php`, `PastorAppointmentAdminController.php` – Appointment request flow and admin tools.
  - `AuthController.php`, `HomeController.php`, `ProfileController.php`, etc. – Core site functionality.

- **Core/**
  - `App.php` – Initializes router, request, auth, settings, error handler.
  - `Router.php`, `Request.php`, `Auth.php`, `Controller.php`, `ErrorHandler.php`, `ErrorLogger.php`, `Database.php`, `Config.php`. Provide infrastructure services.

- **Services/**
  - `PastorScheduleService.php` – Office hours, appointments, counts.
  - `NewsService.php` – CRUD for news articles.
  - `NavigationService.php` – Builds menu tree.
  - `NotificationService.php`, `SettingsService.php`, `UserPreferenceService.php`, etc.

- **Support/**
  - `HtmlSanitizer.php` – DOM-based HTML cleaning.
  - Other helper utilities as needed.

- **Lib/**
  - `Mailer.php` – SMTP abstraction built on PHPMailer.

- **Views/**
  - `layouts/main.php` – Base layout (navbar, footer, modals, toasts).
  - `partials/*` – Navbar, footer, banners, etc.
  - `pastor/news/*` – News module templates (index, form, show).
  - `pastor/appointments/*` – Pending cards, request form, response pages.
  - `admin/pastor/*` – Office hours, calendar.

## `database/`

- `migrations/*.sql` – Timestamped schema/data changes (menu entries, tables).
- Example: `20251120_create_news_articles.sql`, `20251118_pastor_appointments.sql`, `20251124_add_news_publish_state.sql`.

## `public/`

- `index.php` – Entrypoint.
- `assets/css`, `assets/js`, `assets/img` – Static files (Bootstrap, custom CSS, scripts).

## `DOCUMENTATION/`

- `design_document.md` – Master technical documentation index.
- `architecture.md`, `components.md`, `howto.md`, `security.md`, `database.md`, `file_roadmap.md`, `site_test_plan.md`, `security_audit.md`, `unused_items.md`.

> This roadmap highlights the primary files; reference the repository tree for exhaustive listings.
