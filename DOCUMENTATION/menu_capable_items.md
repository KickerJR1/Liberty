# Menu Capable Items (Links, Views, Routes)

This document summarizes the primary routes that can be linked from the menu system, with a short description of what each page does and the URL to use.

## Public
- **Home** — Landing page with carousel, welcome content, contact/prayer actions.  
  Link: `/`
- **Login** — User sign-in.  
  Link: `/login`
- **Register** — Request access.  
  Link: `/register`
- **Forgot Password** — Request password reset.  
  Link: `/forgot-password`
- **Bible** — Bible tools and analytics (if enabled).  
  Link: `/bible`
- **Contact** — Contact form.  
  Link: `/contact`
- **About** — About page.  
  Link: `/about`
- **Beliefs** — Statement of beliefs.  
  Link: `/beliefs`
- **Ministries** — Ministries listing.  
  Link: `/ministries`
- **Missionaries** — Missionaries listing.  
  Link: `/missionaries`
- **Photos** — Photo albums library (if enabled).  
  Link: `/photos`
- **Updates/News** — Updates list.  
  Link: `/updates`
- **Custom Pages** — CMS-driven content pages.  
  Link: `/pages/{slug}`
- **Forms (Public/Private)** — Form listing and form rendering.  
  Link: `/forms` (list), `/forms/{slug}` (view), `/forms/{slug}/submit` (submit)

## Authenticated (General User)
- **Profile** — View/update profile.  
  Link: `/profile`
- **Profile Preferences** — User preferences.  
  Link: `/profile/preferences`
- **Two-Factor Setup/Verify** — 2FA flows.  
  Links: `/two-factor/setup`, `/two-factor/verify`
- **Logout** — End session.  
  Link: `/logout`
- **User Bible/Notes/Bookmarks/Progress** — Logged-in Bible tools.  
  Links: `/bible/notes`, `/bible/bookmarks`, `/bible/progress`

## Admin
- **Dashboard** — Admin overview.  
  Link: `/admin` or `/admin/dashboard`
- **Users / User Directory** — Browse users and roles.  
  Link: `/admin/users`
- **User Manager** — Create/edit users, assign roles.  
  Link: `/admin/user-manager`
- **Roles** — Manage roles.  
  Link: `/admin/roles`
- **ACL** — Manage access control.  
  Link: `/admin/acl`
- **Settings** — Site settings (mail, appearance, admin email, etc.).  
  Link: `/admin/settings`
- **Password Reset Policy/Login** — Admin password options.  
  Links: `/admin/password-reset`, `/admin/password-policy`, `/admin/password_login`
- **Email** — Admin email tools/tests.  
  Link: `/admin/email`
- **Logs** — Admin, error, email logs.  
  Links: `/admin/logs`, `/admin/error-logs`, `/admin/email-log`
- **Updates (Admin)** — Manage news/updates.  
  Link: `/admin/updates`
- **Menu** — Menu manager.  
  Link: `/admin/menu`
- **Banners** — Banner manager.  
  Link: `/admin/banners`
- **Calendar** — Admin calendar categories/events.  
  Links: `/admin/calendar/categories`, `/admin/calendar/events`
- **Ministries (Admin)** — Manage ministries and events.  
  Link: `/admin/ministries`
- **Missionaries (Admin)** — Manage missionaries.  
  Link: `/admin/missionaries`
- **About (Admin)** — Manage About content.  
  Link: `/admin/about`
- **Beliefs (Admin)** — Manage beliefs.  
  Link: `/admin/beliefs`
- **Analytics** — Admin analytics.  
  Link: `/admin/analytics`
- **Photo Library Admin** — Manage albums/photos/categories.  
  Link: `/admin/photos`
- **Pastor Appointment Admin** — Manage pastor appointments.  
  Link: `/pastor/appointments/pending`
- **Developer Reset** — Developer utilities.  
  Link: `/admin/developer-reset`
- **Keepers of the House** — Admin keeper defaults.  
  Link: `/admin/keepers/defaults`
- **Home Intro/Carousel** — Manage home intro and carousel slides.  
  Links: `/admin/home-intro`, `/admin/home-carousel`
- **News/Articles (Pastor)** — Pastor news CRUD.  
  Links: `/pastor/news`, `/pastor/news/create`, `/pastor/news/{slug}`
- **Pastor Prayer Requests** — Pastor prayer request review.  
  Link: `/pastor/prayer-requests`
- **Bible Analytics (Pastor)** — Pastor bible analytics.  
  Link: `/pastor/bible-analytics`

## Forms Module (Admin)
- **Form Builder** — List/create/edit forms.  
  Links: `/admin/forms`, `/admin/forms/create`, `/admin/forms/{id}/edit`
- **Form Clone/Archive** — Manage lifecycle.  
  Links: `/admin/forms/{id}/clone`, `/admin/forms/{id}/archive`
- **Form Submissions** — View submissions, export CSV/Excel.  
  Links: `/admin/forms/{formId}/submissions`, `/admin/forms/{formId}/export`, `/admin/forms/{formId}/export-excel`
- **AI Assistant (Forms)** — Suggest fields via API.  
  Link: `/admin/forms/ai/suggest` (POST)
