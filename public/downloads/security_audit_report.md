## Security Audit Report — 2025-11-12 00:00:00 UTC

### Recent Fixes
- Enforced CSRF protection across key public/admin forms (Contact Us, Send Email, Menu Manager, Role Manager, Email History delete, AJAX reorder).
- Sanitized email history previews to block stored XSS payloads coming from TinyMCE emails.
- Added attachment size checks (5 MB limit/file) and ensured temporary files are deleted immediately after each send.
- Added centralized HTTPS enforcement toggle plus production-only redirect/HSTS.
- Logged all outbound platform emails for accountability and added an admin/pastor-only review console with filtering/deletion.

### Recommended Hardening
1. **Rate limiting**: Apply per-IP and per-session throttles to Contact Us and Send Email endpoints to deter abuse.
2. **reCAPTCHA / hCaptcha**: Gate the public Contact Us form with a CAPTCHA challenge to block automated spam.
3. **Attachment content scanning**: Integrate a malware scanner before forwarding attachments.
4. **Security headers**: Ensure responses include CSP/Referrer-Policy headers tailored to your deployment.
5. **Monitoring**: Feed `error_logs`, `audit_logs`, and `email_logs` into your SIEM to catch anomalies.

Keep this report under version control for traceability, and regenerate it whenever new controls are added.
