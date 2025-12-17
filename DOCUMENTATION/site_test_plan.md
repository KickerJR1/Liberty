# Liberty Baptist Church Portal – Comprehensive Test Plan

## 1. Overview
- **Goal:** Validate end-to-end workflows across the entire site, ensuring each user role experiences the expected behavior.
- **Scope:** Authentication, settings, news module, pastor appointment scheduling, calendar, notifications, session monitoring, office hours, mobile remember-me, and general content pages.
- **Test Execution:** Repeat relevant suites per role (Administrator, Pastor, Secretary, Authenticated Member, Guest) to confirm permissions and UX differences.

## 2. Roles & Environments
| Role | Purpose | Key Capabilities to Verify |
|------|---------|---------------------------|
| Administrator | Full system control | Settings, menu management, session monitor, news publishing, office hours oversight |
| Pastor | Pastoral tools | Office hours, appointments, calendar actions, news authoring |
| Secretary | Operational support | Appointment calendar viewing, news creation (for pastors), notifications |
| Authenticated Member | Standard congregant | Appointment requests, news reading, preferences |
| Guest (Unauthenticated) | Public access | Limited navigation, blocked access to restricted modules |

### Test Data Setup
1. Seed accounts for each role (ensure Secretary distinct).
2. Prepare at least two pastors with office hours configured.
3. Ensure news_default_image and other settings configured.
4. Confirm email/logging endpoints stubbed or accessible for verification.

## 3. Test Suites & Subtests
Each subtest includes a **Goal** and **Steps**. Execute per role where applicable.

### 3.1 Authentication & Session Behavior
#### 3.1.1 Login/Logout (All authenticated roles)
- **Goal:** Verify credential flow, session persistence, logout redirects.
- **Steps:**
  1. Navigate to `/login` and authenticate with role-specific credentials.
  2. Confirm dashboard/home loads with role-specific components.
  3. Use navbar logout; ensure redirect to home with guest menu.

#### 3.1.2 Multi-Factor & Security Prompts (Admin/Pastor if 2FA enabled)
- **Goal:** Validate optional/required 2FA flows.
- **Steps:**
  1. From profile, trigger 2FA setup.
  2. Login again to ensure prompt occurs.
  3. Disable 2FA and confirm removal.

#### 3.1.3 Session Timeout Warning (All authenticated roles)
- **Goal:** Confirm inactivity modal appears and extends sessions.
- **Steps:**
  1. Reduce session timeout in settings (Admin).
  2. Stay idle until warning appears.
  3. Use “Stay Logged In” to extend; verify timer resets.
  4. Let session expire and confirm forced logout.

### 3.2 Navigation & Appearance
#### 3.2.1 Navbar Settings (Admin/Pastor)
- **Goal:** Confirm navbar customization propagates.
- **Steps:**
  1. Adjust gradient colors and fonts in Settings → Navbar Style.
  2. View multiple pages to verify updated styling.
  3. Ensure pastor alert bell displays only for pastor roles with pending requests.

#### 3.2.2 Banner & Footer Configurations (Admin)
- **Goal:** Validate background color selectors and footer text block.
- **Steps:**
  1. Change main background color and confirm across site.
  2. Update footer text block; ensure center alignment, no wrapping.
  3. Verify Facebook icon/link in footer reflects settings.

### 3.3 News Module
Execute as Admin, Pastor, Secretary, Member, Guest.

#### 3.3.1 Create/Edit Article (Admin/Pastor/Secretary)
- **Goal:** Ensure WYSIWYG editor saves formatted content and image handling.
- **Steps:**
  1. Open `/pastor/news/create`.
  2. Confirm publish toggle default state.
  3. Compose article with TinyMCE, insert image, set excerpt.
  4. Save as draft; verify badge shows “Unpublished”.
  5. Edit article, toggle publish switch to “Published”, and save.

#### 3.3.2 Publish/Unpublish Controls (Admin/Pastor/Secretary)
- **Goal:** Validate quick actions on index/show pages.
- **Steps:**
  1. On index, use publish/unpublish buttons; confirm status badge updates without errors.
  2. On show page, use publish toggle forms and ensure success message/redirection.

#### 3.3.3 View Permissions (Member/Guest)
- **Goal:** Confirm only published articles visible to non-editors.
- **Steps:**
  1. As Member, verify only published posts appear in listing and “Read more” works.
  2. Attempt to access draft slug; expect 404.
  3. As Guest, ensure `/pastor/news` redirects to login (per auth requirement).

### 3.4 Pastor Appointments & Calendar

#### 3.4.1 Office Hours Entry (Pastor/Admin)
- **Goal:** Ensure weekly hours save and persist.
- **Steps:**
  1. Navigate to “Pastor Office Hours”.
  2. Enter weekly schedule; save and refresh to confirm persistence.
  3. Add override date and blockout; verify display.

#### 3.4.2 Appointment Request Flow (Member)
- **Goal:** Validate request creation, slots, emails, and notifications.
- **Steps:**
  1. Visit `/pastor/appointment`, choose pastor/date/time.
  2. Submit request; confirm success toast and 10-second redirect to home.
  3. Check that slot is no longer available for conflicting times.

#### 3.4.3 Pastor Calendar Modal Actions (Pastor)
- **Goal:** Ensure appointments open, reply, propose, delete.
- **Steps:**
  1. Open `/admin/pastor/calendar` and click appointment cell.
  2. In modal, send approve/reject; verify event removed or restyled.
  3. Use “Propose New Time” (two-click flow) to send suggestion.
  4. Confirm toast and pending count updates.

#### 3.4.4 Requester Response Flow (Member)
- **Goal:** Validate email link decision without login requirement.
- **Steps:**
  1. From email, open propose-response link (accept/decline).
  2. Confirm page shows appointment details and decision success message.
  3. Ensure pastor receives notification/email summarizing response.

#### 3.4.5 Pending Requests Page (Pastor)
- **Goal:** Check AJAX actions, slot loader, toasts.
- **Steps:**
  1. Open `/pastor/appointments/pending`.
  2. Use reply text, propose new time (auto slot load).
  3. Verify cards disappear upon action and empty-state appears when done.

### 3.5 Session Monitoring & Lockouts (Admin/Pastor)
#### 3.5.1 Real-time Monitor
- **Goal:** Validate AJAX refresh per settings.
- **Steps:**
  1. Set polling interval in settings.
  2. Open monitor page and confirm refresh every configured seconds.
  3. Lock/unlock user session; verify affected user forced out.

#### 3.5.2 Mobile Remember-Me (Admin, Member)
- **Goal:** Ensure feature toggles function.
- **Steps:**
  1. Enable mobile remember-me in settings.
  2. Login via mobile UA, check “Remember” option.
  3. Logout and reopen site; confirm persistent login.
  4. Disable feature, ensure tokens purged and login required.

### 3.6 Notifications & Navbar Alert
#### 3.6.1 Appointment Notifications (Pastor)
- **Goal:** Confirm bell icon count and flashing behavior.
- **Steps:**
  1. With pending requests, observe bell icon visible and animated.
  2. Approve all requests; ensure bell hides after refresh.

#### 3.6.2 System Notifications Table (Admin/Pastor)
- **Goal:** Ensure entries created for appointments and user responses.
- **Steps:**
  1. Trigger appointment request & responses.
  2. Query notifications page (if available) or DB to verify entries exist with correct link.

### 3.7 Settings Coverage (Admin)
#### 3.7.1 Session Monitor Poll Setting
- **Goal:** Validate input boundaries (10–300 seconds).
- **Steps:**
  1. Set <10 seconds and confirm validation error.
  2. Set within range; verify success message.

#### 3.7.2 Background Color Customization
- **Goal:** Ensure custom color applies across pages.
- **Steps:**
  1. Change main background color via settings.
  2. Navigate multiple modules; confirm consistent color.

#### 3.7.3 Footer Text & Facebook URL
- **Goal:** Confirm update flows and roles.
- **Steps:**
  1. Update footer text and URL.
  2. Verify text centered, no wrapping, icon points to new URL.

### 3.8 General Content & Access
#### 3.8.1 Guest Restrictions
- **Goal:** Ensure guests redirected to login for protected pages.
- **Steps:**
  1. Attempt to visit `/pastor/*` routes as guest; expect login redirect.

#### 3.8.2 Authenticated Member Navigation
- **Goal:** Validate menus show role-specific items.
- **Steps:**
  1. Login as general member; ensure pastor/admin menus hidden.
  2. Confirm news index accessible.

## 4. Execution Matrix
| Test Suite | Admin | Pastor | Secretary | Member | Guest |
|------------|:-----:|:------:|:---------:|:------:|:-----:|
| 3.1 Auth | ✔️ | ✔️ | ✔️ | ✔️ | Login blocked |
| 3.2 Nav | ✔️ | ✔️ (limited) | – | – | – |
| 3.3 News | ✔️ | ✔️ | ✔️ | View only | X (redirect) |
| 3.4 Appointments | ✔️ (oversight) | ✔️ | View calendar | Request only | X |
| 3.5 Session Monitor | ✔️ | ✔️ (limited) | X | X | X |
| 3.6 Notifications | ✔️ | ✔️ | – | – | – |
| 3.7 Settings | ✔️ | (subset) | X | X | X |
| 3.8 Access | ✔️ | ✔️ | ✔️ | ✔️ | ✔️ |

## 5. Reporting
- Log each test case with status (Pass/Fail/Blocked) in your tracking system.
- Capture screenshots for regressions (editor pages, calendar modals, settings).
- Document environment info (browser, device, user account).

## 6. Regression Checklist
- After major changes (news publishing, calendar updates, settings), re-run:
  - News publish/unpublish flow.
  - Appointment request to calendar decision cycle.
  - Navbar alert + pending count refresh.
  - Footer text block layout.
  - Session timeouts and remember-me toggle.

## 7. Sign-Off
- QA Lead verifies completion of test matrix per role.
- Stakeholders review findings and approve release only after all critical workflows pass.

---
**Note:** Convert this Markdown to Word/PDF for formal distribution as needed.
