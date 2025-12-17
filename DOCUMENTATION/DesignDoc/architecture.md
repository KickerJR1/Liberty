# Framework Architecture & Folder Structure

## 1. Architectural Overview

The Liberty Baptist Church Portal is a lightweight MVC framework built in PHP 8. Controllers orchestrate HTTP requests, services encapsulate business logic/data access, views provide HTML/JS, and the **Core** layer (router, request, auth, settings, database) provides shared infrastructure. The application favors convention over configuration: adding a controller to `app/Controllers` and registering its route is usually sufficient to make new functionality available.

High-level request flow:

```mermaid
flowchart LR
    Browser -->|HTTP Request| Router
    Router --> Controller
    Controller --> Services
    Services --> Database[(MySQL)]
    Controller --> View
    View --> Browser
```

## 2. Directory Structure

```
root/
├── app/
│   ├── Controllers/           # HTTP endpoints grouped by area (Admin, Pastor, Public, etc.)
│   ├── Core/                  # Framework kernel (Router, Request, Auth, Config, Database, Error handlers)
│   ├── Lib/                   # Reusable libraries (Mailer, session helpers)
│   ├── Services/              # Business logic and data access (PastorScheduleService, NewsService, etc.)
│   ├── Support/               # Utility classes (HtmlSanitizer, helpers)
│   └── Views/                 # PHP templates (public pages, admin panels, partials)
├── config/                    # Application configuration (app.php, database.php, etc.)
├── database/
│   ├── migrations/            # SQL migration scripts (schema + seed data)
│   └── seeds/                 # Optional seeding utilities (if present)
├── DOCUMENTATION/             # Project docs (design_document.md, security audit, etc.)
├── logs/                      # Runtime logs (error.log, access.log)
├── public/                    # Web root (index.php, assets/)
├── routes/                    # web.php (route registration)
├── vendor/                    # Composer dependencies
└── composer.json / composer.lock
```

### Core Relationships

| Component | Description | Key Collaborators |
|-----------|-------------|-------------------|
| `App\Core\Router` | Maps HTTP verbs + paths to controller actions. | Controllers, Request |
| `App\Core\Request` | Encapsulates method, URI, query/body data, file uploads. | Controllers, Auth |
| `App\Core\Auth` | Manages login state, roles, ACL decisions. | Controllers, Services |
| `App\Services\NavigationService` | Builds menu tree based on roles + visibility flags. | Views (navbar) |
| `App\Services\SettingsService` | Provides persisted config values from DB. | Controllers, Views |

Controllers call services (and occasionally libs) to perform work. Views receive associative arrays and render HTML, often using Bootstrap. Libraries like `Mailer` abstract external systems (SMTP) while services stay focused on business logic.

## 3. Component Interaction

- **Controllers ↔ Services:** Controllers remain thin, validating input and invoking services (`PastorScheduleService`, `NewsService`, `NotificationService`) for domain logic.
- **Services ↔ Database:** Services use PDO prepared statements to query/modify MySQL tables defined by migrations.
- **Controllers ↔ Views:** Controllers call `$this->view('path', $data, $layoutData)` to output a template wrapped in `layouts/main.php`.
- **Core Error Handling:** `App\Core\ErrorHandler` catches unhandled exceptions, logs them via `ErrorLogger`, and renders friendly error pages. All new code should either handle errors locally or allow the handler to process them.

## 4. Extensibility Patterns

1. **New Feature Flow:**
   - Create controller/action in `app/Controllers/...`.
   - Implement business logic inside a service (optional but recommended).
   - Register route in `routes/web.php`.
   - Add view(s) to `app/Views/...`.
   - Update navigation via migration or `NavigationService` data.
2. **Configuration:** Add new config entries in `config/*.php` or via the Settings UI. Use `SettingsService` to retrieve dynamic values.
3. **Dependency Injection:** Controllers receive `App\Core\App` and can access `$app->pdo()`, `$app->auth()`, `$app->settings()`, etc.

## 5. Error Handling & Logging

- All HTTP requests go through `App\Core\App->run()` which registers the `ErrorHandler`.
- Controllers should prefer throwing exceptions or returning JSON error structures; fatal issues are logged in `error_logs`.
- Views should not perform database writes; they render data and emit sanitized content.

Refer to [components.md](components.md) for the detailed API of each controller/service, and [howto.md](howto.md) for practical steps.
