# Security Overview

## 1. Mechanisms

| Layer | Mechanism | Description |
|-------|-----------|-------------|
| Authentication | `App\Core\Auth` | Session-based login with optional remember-me tokens (mobile limited). |
| Authorization | Role checks (`requireAdmin()`, `requireEditor()`, `requirePastor()`) + Navigation filtering. |
| CSRF Protection | Automatic token validation for POST requests via `Controller::validateCsrfToken()`. |
| Input Validation | Controllers sanitize/validate parameters before DB interaction. |
| Output Encoding | Views escape variables by default via `htmlspecialchars`. |
| Sanitization | `App\Support\HtmlSanitizer` cleans rich-text content before storage/rendering. |
| File Uploads | News image uploads enforce MIME type, size, and image signature checks. |
| Notifications & Logging | `ErrorLogger` persists errors; `NotificationService` alerts pastors to pending actions. |
| Session Limits | Session timeout modal + auto logout; mobile remember-me toggleable in settings. |
| Rate Limiting | Contact form limited to 5 messages/hour and 100 recipients per submission. |

## 2. Recommended Best Practices
1. **Always validate CSRF tokens** for POST/PUT/DELETE endpoints.
2. **Use prepared statements** (via PDO) for SQL queries.
3. **Escape output** in views unless sanitized HTML is expected.
4. **Restrict uploads** to known directories; never allow user input to dictate file paths.
5. **Enforce roles** in controllers; do not rely solely on navigation filtering.
6. **Log security-relevant events** (failed logins, permission denials) if you add new features.
7. **Throttle mass actions** (emails, notifications, exports) to prevent abuse.

## 3. Common Pitfalls
- **Direct use of `$_POST`/`$_GET`** – Always use `$this->request->input()` to benefit from normalization and JSON payload support.
- **Inconsistent role names** – The system stores lowercase role names; use `strtolower` before comparisons.
- **Missing migrations for menu/routes** – Without formal migrations, different environments diverge, potentially exposing routes without navigation links.
- **Assuming HTML is safe** – Sanitization must occur both when storing and rendering to avoid stored XSS. Use `HtmlSanitizer`.

## 4. CVE Mapping
Recent fixes address exposure similar to:
- **Stored XSS** (CVE-2021-21315 style) – WYSIWYG sanitization added.
- **Upload RCE** (CVE-2020-24955 style) – Image validation enforced.
- **Mass mailing abuse** (analogous to email bombing CVEs) – Rate limits introduced.

Continue monitoring [CVE.org](https://www.cve.org/) and PHP advisories for new vulnerabilities affecting dependencies (PHPMailer, Bootstrap, etc.).
