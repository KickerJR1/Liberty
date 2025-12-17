# Unlinked / Non-Menu Pages

The following routes are active but not exposed through any top-level navigation menu. Add the suggested entries (or verify alternate access) to make them discoverable.

| Link | Description | Suggested Menu Placement |
| --- | --- | --- |
| `/contact` | Public contact form for visitors to reach the church office. | Add “Contact” under the main public navigation (e.g., between “About” and “Ministries”). |
| `/register` | “Request Access” form for new user signup/approval. | Provide a “Request Access” button next to the guest Login button or under the Account dropdown. |
| `/forgot-password` | Password reset request flow. | Add a small “Forgot Password?” link near the guest Login button/menu. |
| `/profile/preferences` | Authenticated user preference center (appearance, notifications). | Nest under the existing Profile dropdown (e.g., “Profile → Preferences”). |
| `/two-factor/setup` & `/two-factor/verify` | Two-factor authentication enrollment/verification steps. | Surface under the Profile dropdown (e.g., “Profile → Security (2FA)”). |
| `/pastor/appointments/pending` | Pastor-facing queue of appointment requests. Currently only reachable from the flashing bell icon. | Add under the Pastor menu (e.g., “Pastor → Pending Appointments”). |
| `/pastor/appointment/respond` | Requester confirmation page from emails when a pastor proposes a new time. (Intended for link-from-email only.) | If a backup menu entry is desired, create a hidden “Appointment Response” item under the public “Pastor Appointment” group. |

_Note:_ Several AJAX/API routes (e.g., `/pastor/appointments/count`, `/session/sidebar-updates`) are intentionally hidden and are not listed here.
