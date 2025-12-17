# Security Audit Report – Liberty Baptist Church Portal

Date: 2025-11-24  
Scope: Application codebase, focusing on OWASP Top 10 classes and issues similar to those published on [CVE.org](https://www.cve.org/).

| # | Finding | Severity | Status | Risk if Unaddressed |
|---|---------|----------|--------|---------------------|
| 1 | **Stored XSS via News WYSIWYG content** – News articles accepted arbitrary HTML and rendered it directly (`app/Views/pastor/news/show.php`), similar in impact to CVE-2021-21315. | **Critical** | **Fixed** (Sanitized content via new `HtmlSanitizer` and applied during save and render.) | Attackers with author access could inject scripts to hijack admin sessions, deface pages, or exfiltrate data for every viewer. |
| 2 | **Unrestricted news image upload** – `NewsController::handleUpload()` only checked file extensions, allowing polyglot uploads (cf. CVE-2020-24955). | **High** | **Fixed** (Enforced MIME/type checks, image validation, and 2 MB limit.) | Malicious users could upload executable payloads (e.g., PHP shells) disguised as images and execute arbitrary code if stored in public webroot. |
| 3 | **Mass-email amplification** – Contact tool allowed unlimited sends per user with large recipient lists, enabling internal spam/DoS. | **Medium** | **Fixed** (Added hourly throttle per user and cap of 100 recipients.) | A compromised account could flood all users with phishing or overwhelm the SMTP service, leading to account lockouts or blacklisting. |
| 4 | **Lack of recipient caps** – Single submission could target entire directory, increasing blast radius of phishing campaigns. | **Low** | **Fixed** (Enforced 100-recipient cap per submission.) | Even with rate limits, a single email could reach thousands, increasing risk of credential theft/phishing success. |

## Remediation Summary
1. **HTML Sanitization:** Introduced `App\Support\HtmlSanitizer` and integrated it when persisting/displaying news bodies, blocking stored XSS.
2. **Safe Uploads:** Validated MIME type, file size, and image signatures before moving uploads to `/uploads/news`.
3. **Contact Rate Limits:** Added per-user throttle (5 emails/hour) and recipient cap to reduce spam/DoS vectors.

## Recommendations
- Periodically re-run static code analysis and dependency scans for newly published CVEs.
- Consider adopting a dedicated HTML sanitization library (e.g., HTMLPurifier) for more granular policies.
- Extend throttling concepts to other message-oriented features (appointment requests, notifications) to maintain parity.
