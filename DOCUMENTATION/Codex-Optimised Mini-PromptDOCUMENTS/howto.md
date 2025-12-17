# How-To Guides

This guide covers the most common extension tasks developers perform in the framework.

## 1. Creating New Views
1. **Design data contract** – Decide what data the controller needs to pass.
2. **Create template** – Add a `.php` file under `app/Views/<namespace>` (e.g., `app/Views/pastor/example.php`).
3. **Render from controller**:
   ```php
   $this->view('pastor/example', ['foo' => $foo], ['title' => 'Example']);
   ```
4. **Use partials** – Include shared UI from `app/Views/partials` (navbar, footer).
5. **Assets** – Place CSS/JS in `public/assets` and reference with `<link>`/`<script>` tags; use cache-busting `filemtime` pattern like other views.

## 2. Creating or Modifying Menu Items
Menus are stored in the `menu` table. Recommended approach is via migration so environments stay in sync.

```sql
INSERT INTO menu (parent_id, title, link, icon, visible, sort_order)
SELECT parent.id, 'New Tool', 'admin/new-tool', 'bi-gear', 1,
       (SELECT COALESCE(MAX(sort_order),0)+1 FROM menu WHERE parent_id = parent.id)
FROM menu parent WHERE parent.title = 'Admin Tools'
  AND NOT EXISTS (SELECT 1 FROM menu WHERE link = 'admin/new-tool');
```

*Steps:*
1. Add migration file in `database/migrations` with the SQL above.
2. Run migration (or apply manually in dev, but keep migration for production).
3. `NavigationService` will automatically surface the item based on visibility and role checks.

## 3. Registering New Routes
Routes live in `routes/web.php`. Use controller class + method references.

```php
$router->get('/pastor/example', [PastorExampleController::class, 'index']);
$router->post('/pastor/example', [PastorExampleController::class, 'store']);
```

- Use `match(['GET','POST'], ...)` for dual-purpose endpoints.
- Admin routes typically start with `/admin/...` and require controller-level access checks (`requireAdmin()`, etc.).

## 4. Adding / Modifying Configuration
Two sources:
1. **Static config (`config/*.php`)** – For environment-level values. Access via `Config::get('app.name')`.
2. **Dynamic settings (DB)** – Managed via `SettingsController`. Access via `$this->app->settings()->get('key', $default)`.

**Example:** Add `site_tagline` setting.
1. Add default in `config/app.php`: `'tagline' => env('APP_TAGLINE', 'A caring church family')`.
2. Add field in settings UI (if needed) via `SettingsController`.
3. Use in views: `<?= htmlspecialchars($settings->get('site_tagline', Config::get('app.tagline'))) ?>`.

## 5. Creating Controllers/Services
- Extend `App\Core\Controller`. Inject dependencies via constructor if needed.
- Place service classes under `app/Services`, injecting PDO in constructor.
- Use prepared statements and return arrays; controllers should not embed SQL.

## 6. Running Migrations
Migrations are raw SQL files. In deployment pipeline, execute in timestamp order:
```
mysql -u user -p dbname < database/migrations/20251120_create_news_articles.sql
```

Maintain idempotency using `CREATE TABLE IF NOT EXISTS` or `INSERT ... ON DUPLICATE KEY`.

## 7. Testing / Debugging
- Use `logs/error.log` for PHP warnings.
- Check `error_logs` DB table for friendly error details.
- Enable verbose output by setting `APP_DEBUG` env or using `Config`.

For additional security/architecture guidance see `security.md` and `architecture.md`.
