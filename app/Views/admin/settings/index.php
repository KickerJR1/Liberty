<?php
/**
 * This file is part of the Liberty Baptist application.
 *
 * This code was generated with the help and grace of God.
 *
 * @package  App\\Views
 * @brief    View for index.
 */
$cardOrder = $settingsCardOrder ?? [];
$hasQuickStats = !empty($quickStats);
$allowedCards = [
    'site_identity',
    'quick_stats',
    'authentication',
    'session',
    'pastor_appointment_templates',
    'page',
    'visibility',
    'mail_settings',
    'navbar_style',
    'timezone',
    'prayer_notifications',
    'news_defaults',
    'admin_email',
    'maintenance',
];
$cardOrder = array_values(array_filter($cardOrder, function ($cardId) use ($hasQuickStats, $allowedCards) {
    if (!in_array($cardId, $allowedCards, true)) {
        return false;
    }
    if ($cardId === 'quick_stats') {
        return $hasQuickStats;
    }
    if ($cardId === 'account_requests') {
        return false;
    }
    if ($cardId === 'site_buttons') {
        return false;
    }
    if (in_array($cardId, ['bible_app', 'photo_albums', 'ministries_display'], true)) {
        return false;
    }
    if (in_array($cardId, ['two_factor', 'password_policy', 'password_reset_actions', 'password_login'], true)) {
        return false;
    }
    if (in_array($cardId, ['session_timeout', 'session_monitor'], true)) {
        return false;
    }
    if ($cardId === 'mobile_remember') {
        return false;
    }
    if ($cardId === 'admin_colors') {
        return false;
    }
    return true;
}));

$renderSettingsCard = function (string $cardId) use (
    $siteTitle,
    $siteFont,
    $siteFontSize,
    $siteFontColor,
    $siteFontBold,
    $siteFontItalic,
    $siteFontUnderline,
    $requireAccountVerification,
    $quickStats,
    $forceTwoFactor,
    $mode,
    $policy,
    $passwordLoginEnabled,
    $loginRateLimitThreshold,
    $sessionTimeoutEnabled,
    $sessionTimeoutMinutes,
    $mail,
    $httpsEnforced,
    $isProductionEnv,
    $navbarStyle,
    $webSafeFonts,
    $showLeadersPublic,
    $currentTimezone,
    $timezoneOptions,
    $adminBackgroundColor,
    $mainBackgroundColor,
    $footerFacebookUrl,
    $sessionMonitorPollSeconds,
    $footerText,
    $newsDefaultImage,
    $mobileRememberEnabled,
    $resettableUsers,
    $prayerRequestEmail,
    $bibleEnabled,
    $photoAlbumsEnabled,
    $appointmentEmailTemplates,
    $buttonStyle,
    $adminEmail,
    $maintenanceEnabled,
    $maintenanceAllowedIps
    ) {
        switch ($cardId) {
        case 'admin_email':
            ?>
            <div class="card shadow-sm h-100">
                <div class="card-body">
                    <h5 class="card-title">Administrative Email</h5>
                    <p class="text-muted">Used for support requests submitted from error pages. Also receives a copy of the requester.</p>
                    <form method="POST">
                        <input type="hidden" name="action" value="update_admin_email">
                        <div class="mb-3">
                            <label class="form-label" for="adminEmailInput">Admin email</label>
                            <input type="email"
                                   id="adminEmailInput"
                                   name="admin_email"
                                   class="form-control"
                                   value="<?= htmlspecialchars($adminEmail ?? '') ?>"
                                   placeholder="admin@example.com">
                            <div class="form-text">Leave blank to skip admin notifications.</div>
                        </div>
                        <button class="btn btn-primary">Save Email</button>
                    </form>
                </div>
            </div>
            <?php
            break;
        case 'site_identity':
            ?>
            <div class="card shadow-sm h-100">
                <div class="card-body">
                    <h5 class="card-title">Site Identity</h5>
                    <p class="text-muted">Set the name that appears in the navigation bar and other branding spots.</p>
                    <form method="POST">
                        <input type="hidden" name="action" value="update_site">
                        <div class="mb-3">
                            <label class="form-label" for="siteTitleInput">Site Title</label>
                            <input
                                type="text"
                                id="siteTitleInput"
                                name="site_title"
                                class="form-control"
                                maxlength="100"
                                value="<?= htmlspecialchars($siteTitle) ?>"
                                required
                            >
                            <div class="form-text">This appears in the top-left corner and emails by default.</div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label" for="siteFontSelect">Site Font</label>
                            <select name="site_font" id="siteFontSelect" class="form-select">
                                <?php foreach ($webSafeFonts as $value => $label): ?>
                                    <option value="<?= htmlspecialchars($value) ?>" <?= $siteFont === $value ? 'selected' : '' ?>>
                                        <?= htmlspecialchars($label) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="row g-3 align-items-end">
                            <div class="col-md-4">
                                <label class="form-label" for="siteFontSizeInput">Font Size (px)</label>
                                <input
                                    type="number"
                                    id="siteFontSizeInput"
                                    name="site_font_size"
                                    class="form-control"
                                    min="10"
                                    max="72"
                                    value="<?= (int)$siteFontSize ?>"
                                >
                            </div>
                            <div class="col-md-4">
                                <label class="form-label" for "siteFontColorInput">Font Color</label>
                                <input
                                    type="color"
                                    id="siteFontColorInput"
                                    name="site_font_color"
                                    class="form-control form-control-color"
                                    value="<?= htmlspecialchars($siteFontColor) ?>"
                                >
                            </div>
                            <div class="col-md-4">
                                <label class="form-label d-block">Font Style</label>
                                <div class="d-flex gap-2 flex-wrap">
                                    <div class="form-check">
                                        <input class="form-check-input" type="checkbox" value="1" id="siteFontBold" name="site_font_bold" <?= !empty($siteFontBold) ? 'checked' : '' ?>>
                                        <label class="form-check-label" for="siteFontBold">Bold</label>
                                    </div>
                                    <div class="form-check">
                                        <input class="form-check-input" type="checkbox" value="1" id="siteFontItalic" name="site_font_italic" <?= !empty($siteFontItalic) ? 'checked' : '' ?>>
                                        <label class="form-check-label" for="siteFontItalic">Italic</label>
                                    </div>
                                    <div class="form-check">
                                        <input class="form-check-input" type="checkbox" value="1" id="siteFontUnderline" name="site_font_underline" <?= !empty($siteFontUnderline) ? 'checked' : '' ?>>
                                        <label class="form-check-label" for="siteFontUnderline">Underline</label>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <?php if ($isProductionEnv): ?>
                          <div class="form-check form-switch mt-3">
                            <input type="hidden" name="enforce_https" value="0">
                            <input
                              class="form-check-input"
                              type="checkbox"
                              role="switch"
                              id="enforceHttpsSwitch"
                              name="enforce_https"
                              value="1"
                              <?= !empty($httpsEnforced) ? 'checked' : '' ?>
                            >
                            <label class="form-check-label" for="enforceHttpsSwitch">
                              Require HTTPS for production traffic
                            </label>
                          </div>
                          <p class="small text-muted mb-0">
                            When enabled, all production traffic is forced to HTTPS with automatic redirects and HSTS headers.
                          </p>
                        <?php else: ?>
                          <div class="alert alert-info mt-3 mb-0">
                            HTTPS enforcement can be configured once the environment is set to production.
                          </div>
                        <?php endif; ?>
                        <button class="btn btn-primary mt-3">Save Site Title</button>
                    </form>
                </div>
            </div>
            <?php
            break;
        case 'navbar_style':
            $previewStyle = $navbarStyle['use_gradient']
                ? "background-image: linear-gradient(90deg, {$navbarStyle['background_start']}, {$navbarStyle['background_end']});"
                : "background-color: {$navbarStyle['menu_background']};";
            if (!empty($navbarStyle['font_family']) && $navbarStyle['font_family'] !== 'inherit') {
                $previewStyle .= "font-family: {$navbarStyle['font_family']};";
            }
            $previewStyle .= "color: {$navbarStyle['font_color']};";
            $previewStyle .= "font-size: {$navbarStyle['font_size']}px;";
            if (!empty($navbarStyle['font_bold'])) {
                $previewStyle .= "font-weight: 700;";
            }
            if (!empty($navbarStyle['font_italic'])) {
                $previewStyle .= "font-style: italic;";
            }
            if (!empty($navbarStyle['font_underline'])) {
                $previewStyle .= "text-decoration: underline;";
            }
            ?>
            <div class="card shadow-sm h-100">
                <div class="card-body">
                    <h5 class="card-title">Navbar Style</h5>
                    <p class="text-muted">Configure menu bar background, hover/active colors, and typography (also applied to the site footer).</p>
                    <form method="POST">
                        <input type="hidden" name="action" value="update_navbar_style">
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label">Background Color</label>
                                <input type="color"
                                       class="form-control form-control-color"
                                       name="navbar_background_start"
                                       value="<?= htmlspecialchars($navbarStyle['background_start']) ?>">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Gradient End</label>
                                <input type="color"
                                       class="form-control form-control-color"
                                       name="navbar_background_end"
                                       value="<?= htmlspecialchars($navbarStyle['background_end']) ?>">
                            </div>
                        </div>
                        <div class="form-check form-switch mt-3 mb-3">
                            <input type="hidden" name="navbar_use_gradient" value="0">
                            <input class="form-check-input"
                                   type="checkbox"
                                   id="navbarUseGradient"
                                   name="navbar_use_gradient"
                                   value="1"
                                   <?= !empty($navbarStyle['use_gradient']) ? 'checked' : '' ?>>
                            <label class="form-check-label" for="navbarUseGradient">Apply gradient between the two colors</label>
                        </div>
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label">Menu Background (solid)</label>
                                <input type="color"
                                       class="form-control form-control-color"
                                       name="navbar_menu_background"
                                       value="<?= htmlspecialchars($navbarStyle['menu_background']) ?>">
                                <div class="form-text">Used when gradient is off, and as the base color.</div>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Font Family</label>
                                <select name="navbar_font_family" class="form-select">
                                    <?php foreach ($webSafeFonts as $value => $label): ?>
                                        <option value="<?= htmlspecialchars($value) ?>" <?= $navbarStyle['font_family'] === $value ? 'selected' : '' ?>>
                                            <?= htmlspecialchars($label) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>
                        <div class="row g-3 mt-1">
                            <div class="col-md-4">
                                <label class="form-label">Font Size (px)</label>
                                <input type="number"
                                       class="form-control"
                                       name="navbar_font_size"
                                       min="8"
                                       max="48"
                                       value="<?= (int)$navbarStyle['font_size'] ?>">
                            </div>
                            <div class="col-md-4">
                                <label class="form-label">Font Color</label>
                                <input type="color"
                                       class="form-control form-control-color"
                                       name="navbar_font_color"
                                       value="<?= htmlspecialchars($navbarStyle['font_color']) ?>">
                            </div>
                            <div class="col-md-4">
                                <label class="form-label">Hover Font Color</label>
                                <input type="color"
                                       class="form-control form-control-color"
                                       name="navbar_hover_color"
                                       value="<?= htmlspecialchars($navbarStyle['hover_color']) ?>">
                            </div>
                        </div>
                        <div class="row g-3 mt-1">
                            <div class="col-md-4">
                                <label class="form-label">Active/Selected Font Color</label>
                                <input type="color"
                                       class="form-control form-control-color"
                                       name="navbar_active_color"
                                       value="<?= htmlspecialchars($navbarStyle['active_color']) ?>">
                            </div>
                            <div class="col-md-8 d-flex align-items-end gap-3 flex-wrap">
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" value="1" id="navbarFontBold" name="navbar_font_bold" <?= !empty($navbarStyle['font_bold']) ? 'checked' : '' ?>>
                                    <label class="form-check-label" for="navbarFontBold">Bold</label>
                                </div>
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" value="1" id="navbarFontItalic" name="navbar_font_italic" <?= !empty($navbarStyle['font_italic']) ? 'checked' : '' ?>>
                                    <label class="form-check-label" for="navbarFontItalic">Italic</label>
                                </div>
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" value="1" id="navbarFontUnderline" name="navbar_font_underline" <?= !empty($navbarStyle['font_underline']) ? 'checked' : '' ?>>
                                    <label class="form-check-label" for="navbarFontUnderline">Underline</label>
                                </div>
                            </div>
                        </div>
                        <div class="mt-3">
                            <label class="form-label">Preview</label>
                            <div class="rounded p-3 text-white" style="<?= htmlspecialchars($previewStyle) ?>">
                                <div class="d-flex justify-content-between">
                                    <span><i class="bi bi-house-door"></i> Brand</span>
                                    <span style="color: <?= htmlspecialchars($navbarStyle['hover_color']) ?>;"><i class="bi bi-list"></i> Hover</span>
                                    <span style="color: <?= htmlspecialchars($navbarStyle['active_color']) ?>; text-decoration: <?= !empty($navbarStyle['font_underline']) ? 'underline' : 'none' ?>;">Active</span>
                                </div>
                            </div>
                        </div>
                        <button class="btn btn-primary mt-3">Save Navbar Style</button>
                        <p class="small text-muted mt-2 mb-0">
                            Colors accept HEX values. Gradients are linear from left (start) to right (end). Font updates apply across the entire navigation bar.
                        </p>
                    </form>
                </div>
            </div>
            <?php
            break;
        case 'quick_stats':
            ?>
            <div class="card shadow-sm h-100">
                <div class="card-body">
                    <h5 class="card-title">Quick Stats</h5>
                    <?php
                        $quickStatsData = $quickStats;
                        $quickStatsClosable = false;
                        $quickStatsWrap = false;
                        include view_path('partials/quick-stats.php');
                    ?>
                </div>
            </div>
            <?php
            break;
        case 'authentication':
            $flaggedUsers = array_filter($resettableUsers, function ($user) {
                return !empty($user['force_password_reset']);
            });
            ?>
            <div class="card shadow-sm h-100">
                <div class="card-body">
                    <h5 class="card-title">Authentication</h5>
                    <p class="text-muted">Manage login options, two-factor defaults, password rules, and forced resets.</p>

                    <div class="row g-4">
                        <div class="col-12 col-lg-6">
                            <div class="mb-4">
                                <h6 class="fw-semibold">Username &amp; Password Login</h6>
                                <p class="text-muted small">Toggle password-based login and rate limiting for failed attempts.</p>
                                <form method="POST">
                                    <input type="hidden" name="action" value="update_password_login">
                                    <div class="form-check form-switch mb-3">
                                        <input class="form-check-input" type="checkbox" role="switch" id="enableLogin" name="enable_login" value="1" <?= !empty($passwordLoginEnabled) ? 'checked' : '' ?>>
                                        <label class="form-check-label" for="enableLogin">Enable username/password login</label>
                                    </div>
                                    <div class="mb-3">
                                        <label class="form-label" for="loginRateLimitThreshold">Failed attempts before rate limiting</label>
                                        <input
                                            type="number"
                                            class="form-control"
                                            id="loginRateLimitThreshold"
                                            name="login_rate_limit_threshold"
                                            min="0"
                                            max="50"
                                            value="<?= (int)$loginRateLimitThreshold ?>"
                                        >
                                        <div class="form-text">
                                            After this many failed attempts from the same IP, login requests are paused. Use 0 to disable rate limiting.
                                        </div>
                                    </div>
                                    <button class="btn btn-primary">Save Login Setting</button>
                                    <p class="small text-muted mt-2 mb-0">If disabled, users must authenticate via other approved mechanisms.</p>
                                </form>
                            </div>
                            <div>
                                <h6 class="fw-semibold">Two-Factor Authentication</h6>
                                <p class="text-muted small">Set the default 2FA requirement for the site.</p>
                                <form method="POST">
                                    <input type="hidden" name="action" value="update_2fa">
                                    <div class="mb-3">
                                        <label class="form-label">Site Mode</label>
                                        <select name="mode" class="form-select" <?= !empty($forceTwoFactor) ? 'disabled' : '' ?>>
                                            <option value="off" <?= $mode === 'off' ? 'selected' : '' ?>>Off - Disabled</option>
                                            <option value="optional" <?= $mode === 'optional' ? 'selected' : '' ?>>Optional - Users may enable</option>
                                            <option value="required" <?= $mode === 'required' ? 'selected' : '' ?>>Required - Enforce for all users</option>
                                        </select>
                                        <?php if (!empty($forceTwoFactor)): ?>
                                            <div class="form-text text-warning">Mode locked to "Required" while force is enabled.</div>
                                        <?php endif; ?>
                                    </div>
                                    <div class="form-check form-switch mb-3">
                                        <input class="form-check-input" type="checkbox" role="switch" id="forceTwoFactor" name="force_two_factor" value="1" <?= !empty($forceTwoFactor) ? 'checked' : '' ?>>
                                        <label class="form-check-label" for="forceTwoFactor">Force two-factor authentication for all users</label>
                                    </div>
                                    <button class="btn btn-primary">Save 2FA Settings</button>
                                    <p class="small text-muted mt-2 mb-0">Individual users can still be required via the Users page.</p>
                                </form>
                            </div>
                            <div class="mt-4">
                                <h6 class="fw-semibold">Account Requests</h6>
                                <p class="text-muted small">Require new requestors to verify their email before administrators review them.</p>
                                <form method="POST">
                                    <input type="hidden" name="action" value="update_account_requests">
                                    <div class="form-check form-switch mb-3">
                                        <input
                                            class="form-check-input"
                                            type="checkbox"
                                            id="requireAccountVerification"
                                            name="require_account_verification"
                                            value="1"
                                            <?= !empty($requireAccountVerification) ? 'checked' : '' ?>
                                        >
                                        <label class="form-check-label" for="requireAccountVerification">
                                            Require email verification before review
                                        </label>
                                    </div>
                                    <button class="btn btn-primary">Save Preference</button>
                                    <p class="small text-muted mt-2 mb-0">
                                        When enabled, users must click a verification link sent to their email before administrators can approve the request.
                                    </p>
                                </form>
                            </div>
                        </div>

                        <div class="col-12 col-lg-6">
                            <h6 class="fw-semibold">Password Complexity</h6>
                            <p class="text-muted small">Define the minimum password requirements.</p>
                            <form method="POST">
                                <input type="hidden" name="action" value="update_password">
                                <div class="row g-3">
                                    <div class="col-md-6">
                                        <label class="form-label">Uppercase Letters</label>
                                        <input type="number" name="policy[uppercase]" min="0" class="form-control" value="<?= (int)$policy['uppercase'] ?>">
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label">Lowercase Letters</label>
                                        <input type="number" name="policy[lowercase]" min="0" class="form-control" value="<?= (int)$policy['lowercase'] ?>">
                                    </div>
                                    <div class="col-md-4">
                                        <label class="form-label">Digits</label>
                                        <input type="number" name="policy[digits]" min="0" class="form-control" value="<?= (int)$policy['digits'] ?>">
                                    </div>
                                    <div class="col-md-4">
                                        <label class="form-label">Special Characters</label>
                                        <input type="number" name="policy[special]" min="0" class="form-control" value="<?= (int)$policy['special'] ?>">
                                    </div>
                                    <div class="col-md-4">
                                        <label class="form-label">Minimum Length</label>
                                        <input type="number" name="policy[min_length]" min="1" class="form-control" value="<?= (int)$policy['min_length'] ?>">
                                    </div>
                                </div>
                                <button class="btn btn-primary mt-3">Save Password Policy</button>
                            </form>

                            <div class="mt-4 pt-3 border-top">
                                <div class="d-flex justify-content-between align-items-start mb-2">
                                    <div>
                                        <h6 class="fw-semibold mb-0">Forced Password Resets</h6>
                                        <p class="text-muted small mb-0">Require individual accounts or everyone to update their password at next login.</p>
                                    </div>
                                    <span class="badge bg-secondary"><?= count($flaggedUsers) ?> pending</span>
                                </div>

                                <form method="POST" class="row g-3 align-items-end mb-4">
                                    <input type="hidden" name="action" value="force_password_reset">
                                    <input type="hidden" name="scope" value="user">
                                    <div class="col-md-7">
                                        <label class="form-label">Select User</label>
                                        <select name="user_id" class="form-select" required>
                                            <option value="">Choose a user</option>
                                            <?php foreach ($resettableUsers as $user): ?>
                                                <option value="<?= (int)$user['id'] ?>">
                                                    <?= htmlspecialchars($user['username']) ?>
                                                    <?= !empty($user['force_password_reset']) ? ' (pending reset)' : '' ?>
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                    <div class="col-md-5 d-flex gap-2">
                                        <button class="btn btn-warning w-100" name="intent" value="force">
                                            <i class="bi bi-exclamation-triangle"></i> Require Reset
                                        </button>
                                        <button class="btn btn-outline-secondary w-100" name="intent" value="clear">
                                            <i class="bi bi-x-circle"></i> Clear
                                        </button>
                                    </div>
                                </form>

                                <form method="POST" class="d-flex flex-wrap gap-2 mb-4">
                                    <input type="hidden" name="action" value="force_password_reset">
                                    <input type="hidden" name="scope" value="all">
                                    <button class="btn btn-danger" name="intent" value="force_all"
                                            onclick="return confirm('Force every user to reset their password on next login?');">
                                        <i class="bi bi-people-fill"></i> Require Everyone
                                    </button>
                                    <button class="btn btn-outline-secondary" name="intent" value="clear_all">
                                        <i class="bi bi-eraser"></i> Clear Everyone
                                    </button>
                                </form>

                                <div>
                                    <h6 class="text-uppercase text-muted small">Users Pending Reset</h6>
                                    <?php if (!empty($flaggedUsers)): ?>
                                        <ul class="list-group list-group-flush">
                                            <?php foreach ($flaggedUsers as $user): ?>
                                                <li class="list-group-item d-flex justify-content-between align-items-center">
                                                    <span><?= htmlspecialchars($user['username']) ?></span>
                                                    <span class="badge bg-warning text-dark">required</span>
                                                </li>
                                            <?php endforeach; ?>
                                        </ul>
                                    <?php else: ?>
                                        <p class="text-muted mb-0">No accounts are currently required to reset their password.</p>
                                    <?php endif; ?>
                                </div>
                            </div>

                            <div class="mt-4 pt-3 border-top">
                                <h6 class="fw-semibold">Mobile Remember Me</h6>
                                <p class="text-muted small">Allow mobile users to stay signed in on the same device using a secure long-lived token.</p>
                                <div class="alert alert-info">
                                    Applies only to mobile devices. Desktop browsers continue to follow normal session rules.
                                </div>
                                <form method="POST" class="d-flex flex-column gap-2">
                                    <input type="hidden" name="action" value="update_mobile_remember">
                                    <input type="hidden" name="mobile_remember_enabled" value="<?= $mobileRememberEnabled ? '0' : '1' ?>">
                                    <div class="d-flex align-items-center justify-content-between flex-wrap gap-2">
                                        <div>
                                            <div class="fw-semibold mb-1">Status: <?= $mobileRememberEnabled ? 'Enabled' : 'Disabled' ?></div>
                                            <div class="text-muted small mb-0">Tokens are issued only to mobile browsers.</div>
                                        </div>
                                        <button class="btn <?= $mobileRememberEnabled ? 'btn-danger' : 'btn-success' ?>">
                                            <i class="bi <?= $mobileRememberEnabled ? 'bi-toggle-off' : 'bi-toggle-on' ?>"></i>
                                            <?= $mobileRememberEnabled ? 'Deactivate' : 'Activate' ?>
                                        </button>
                                    </div>
                                </form>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <?php
            break;
        case 'session':
            ?>
            <div class="card shadow-sm h-100">
                <div class="card-body">
                    <h5 class="card-title">Session</h5>
                    <p class="text-muted">Configure session timeout and monitoring refresh interval.</p>
                    <div class="row g-4">
                        <div class="col-12 col-lg-6">
                            <h6 class="fw-semibold">Session Timeout</h6>
                            <p class="text-muted small">Log users out after inactivity and warn them before expiration.</p>
                            <form method="POST">
                                <input type="hidden" name="action" value="update_session">
                                <div class="form-check form-switch mb-3">
                                    <input
                                        class="form-check-input"
                                        type="checkbox"
                                        role="switch"
                                        id="sessionTimeoutEnabled"
                                        name="session_timeout_enabled"
                                        value="1"
                                        <?= !empty($sessionTimeoutEnabled) ? 'checked' : '' ?>
                                    >
                                    <label class="form-check-label" for="sessionTimeoutEnabled">Enable automatic logout for inactive users</label>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label" for="sessionTimeoutMinutes">Timeout (minutes)</label>
                                    <input
                                        type="number"
                                        min="1"
                                        max="1440"
                                        step="1"
                                        id="sessionTimeoutMinutes"
                                        name="session_timeout_minutes"
                                        class="form-control"
                                        value="<?= (int)$sessionTimeoutMinutes ?>"
                                        required
                                    >
                                    <div class="form-text">Default is 30 minutes. Maximum allowed is 24 hours.</div>
                                </div>
                                <button class="btn btn-primary">Save Session Settings</button>
                                <p class="small text-muted mt-2 mb-0">
                                    Users see a popup one minute before timeout and can extend their session when enabled.
                                </p>
                            </form>
                        </div>
                        <div class="col-12 col-lg-6">
                            <h6 class="fw-semibold">Session Monitor</h6>
                            <p class="text-muted small">Control how often the real-time session monitor refreshes (AJAX polling).</p>
                            <form method="POST">
                                <input type="hidden" name="action" value="update_session_monitor">
                                <div class="mb-3">
                                    <label class="form-label" for="sessionMonitorPoll">Polling Interval (seconds)</label>
                                    <input
                                      type="number"
                                      class="form-control"
                                      id="sessionMonitorPoll"
                                      name="session_monitor_poll_seconds"
                                      min="10"
                                      max="300"
                                      value="<?= (int)$sessionMonitorPollSeconds ?>"
                                      required
                                    >
                                    <div class="form-text">Default is 30 seconds. Minimum 10 seconds, maximum 300 seconds.</div>
                                </div>
                                <button class="btn btn-primary">Save Session Monitor Settings</button>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
            <?php
            break;
        case 'pastor_appointment_templates':
            $statusLabels = [
                'accepted' => 'Approved Requests',
                'denied' => 'Rejected Requests',
                'suggested' => 'Proposed New Time',
                'deleted' => 'Deleted Requests',
            ];
            ?>
            <div class="card shadow-sm h-100">
                <div class="card-body">
                    <h5 class="card-title">Pastor Appointment Emails</h5>
                    <p class="text-muted">
                        Customize the subject and body used when pastors approve, reject, propose a new time, or delete an appointment request.
                        Placeholders like <code>{{requester_name}}</code>, <code>{{pastor_name}}</code>, <code>{{topic}}</code>,
                        <code>{{requested_time}}</code>, <code>{{suggested_time}}</code>, <code>{{reply_message}}</code>,
                        <code>{{site_name}}</code>, <code>{{accept_url}}</code>, and <code>{{decline_url}}</code> will be replaced automatically.
                    </p>
                    <form method="POST">
                        <input type="hidden" name="action" value="update_pastor_appointment_templates">
                        <?php foreach ($statusLabels as $statusKey => $label): ?>
                            <?php $template = $appointmentEmailTemplates[$statusKey] ?? ['subject' => '', 'body' => '']; ?>
                            <div class="mb-4 border rounded p-3 bg-light">
                                <div class="fw-semibold mb-2"><?= htmlspecialchars($label) ?></div>
                                <div class="mb-3">
                                    <label class="form-label">Subject</label>
                                    <input
                                        type="text"
                                        name="templates[<?= htmlspecialchars($statusKey) ?>][subject]"
                                        class="form-control"
                                        maxlength="180"
                                        value="<?= htmlspecialchars($template['subject'] ?? '') ?>"
                                        required
                                    >
                                </div>
                                <div class="mb-3">
                                    <label class="form-label">Body</label>
                                    <textarea
                                        class="form-control"
                                        rows="4"
                                        name="templates[<?= htmlspecialchars($statusKey) ?>][body]"
                                        required
                                    ><?= htmlspecialchars($template['body'] ?? '') ?></textarea>
                                    <div class="form-text">Use double braces for placeholders, e.g., <code>{{topic}}</code>.</div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                        <button class="btn btn-primary" type="submit">Save Templates</button>
                    </form>
                </div>
            </div>
            <?php
            break;
        case 'news_defaults':
            ?>
            <div class="card shadow-sm h-100">
                <div class="card-body">
                    <h5 class="card-title">News Defaults</h5>
                    <p class="text-muted">Set the default image used when authors do not upload one.</p>
                    <form method="POST" enctype="multipart/form-data">
                        <input type="hidden" name="action" value="update_news_defaults">
                        <div class="mb-3">
                            <label class="form-label">Default News Image</label>
                            <input type="file" name="news_default_image" class="form-control" accept="image/*">
                            <?php if (!empty($newsDefaultImage)): ?>
                                <div class="mt-2">
                                    <img src="<?= htmlspecialchars($newsDefaultImage) ?>" alt="Default news image" style="max-width: 200px; border-radius: 4px;">
                                </div>
                            <?php endif; ?>
                            <div class="form-text">If none is provided when creating an article, this image is used.</div>
                        </div>
                        <button class="btn btn-primary">Save News Defaults</button>
                    </form>
                </div>
            </div>
            <?php
            break;
        case 'maintenance':
            $ipList = array_filter(array_map('trim', preg_split('/[,\s]+/', (string)$maintenanceAllowedIps)));
            $allowedDisplay = implode("\n", $ipList);
            $currentIp = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
            ?>
            <div class="card shadow-sm h-100">
                <div class="card-body">
                    <h5 class="card-title">Maintenance Mode</h5>
                    <p class="text-muted">
                        Show a maintenance page to everyone except the IP addresses you approve. Assets and uploads stay accessible.
                    </p>
                    <form method="POST">
                        <input type="hidden" name="action" value="update_maintenance">
                        <input type="hidden" name="maintenance_enabled" value="0">
                        <div class="form-check form-switch mb-3">
                            <input
                                class="form-check-input"
                                type="checkbox"
                                role="switch"
                                id="maintenanceEnabled"
                                name="maintenance_enabled"
                                value="1"
                                <?= !empty($maintenanceEnabled) ? 'checked' : '' ?>
                            >
                            <label class="form-check-label" for="maintenanceEnabled">Enable maintenance mode</label>
                        </div>
                        <div class="mb-3">
                            <label class="form-label" for="maintenanceIps">Allowed IP addresses</label>
                            <textarea
                                class="form-control"
                                id="maintenanceIps"
                                name="maintenance_allowed_ips"
                                rows="3"
                                placeholder="123.45.67.89"><?= htmlspecialchars($allowedDisplay) ?></textarea>
                            <div class="form-text">
                                One address per line or comma-separated. Current IP: <code><?= htmlspecialchars($currentIp) ?></code> (auto-added when enabling).
                            </div>
                        </div>
                        <button class="btn btn-primary">Save Maintenance Settings</button>
                        <p class="small text-muted mt-2 mb-0">
                            Anyone not on the list sees the maintenance page that uses <code>public/assets/images/Other/Rest.png</code>.
                        </p>
                    </form>
                </div>
            </div>
            <?php
            break;
        case 'visibility':
            $bibleEnabledFlag = !empty($bibleEnabled);
            $photoEnabledFlag = !empty($photoAlbumsEnabled);
            ?>
            <div class="card shadow-sm h-100">
                <div class="card-body">
                    <h5 class="card-title">Visibility</h5>
                    <p class="text-muted">Control which public modules and details are visible to visitors.</p>
                    <div class="row g-4">
                        <div class="col-12 col-lg-4">
                            <h6 class="fw-semibold">Bible App</h6>
                            <p class="text-muted small">
                                Toggle the Bible experience in site navigation. Advanced tools stay restricted for guests.
                            </p>
                            <form method="POST">
                                <input type="hidden" name="action" value="update_bible_app">
                                <input type="hidden" name="bible_enabled" value="<?= $bibleEnabledFlag ? '0' : '1' ?>">
                                <div class="alert <?= $bibleEnabledFlag ? 'alert-success' : 'alert-secondary' ?> mb-3">
                                    <?= $bibleEnabledFlag
                                        ? 'The Bible app is enabled.'
                                        : 'The Bible app is disabled for everyone.' ?>
                                </div>
                                <button class="btn <?= $bibleEnabledFlag ? 'btn-outline-danger' : 'btn-outline-primary' ?>">
                                    <?= $bibleEnabledFlag ? 'Disable Bible App' : 'Enable Bible App' ?>
                                </button>
                            </form>
                        </div>
                        <div class="col-12 col-lg-4">
                            <h6 class="fw-semibold">Photo Albums</h6>
                            <p class="text-muted small">
                                Show or hide the Photo Albums module in navigation. Guests still cannot view albums.
                            </p>
                            <form method="POST">
                                <input type="hidden" name="action" value="update_photo_albums">
                                <input type="hidden" name="photo_albums_enabled" value="<?= $photoEnabledFlag ? '0' : '1' ?>">
                                <div class="alert <?= $photoEnabledFlag ? 'alert-success' : 'alert-secondary' ?> mb-3">
                                    <?= $photoEnabledFlag ? 'Photo albums are enabled.' : 'Photo albums are hidden for everyone.' ?>
                                </div>
                                <button class="btn <?= $photoEnabledFlag ? 'btn-outline-danger' : 'btn-outline-primary' ?>">
                                    <?= $photoEnabledFlag ? 'Disable Photo Albums' : 'Enable Photo Albums' ?>
                                </button>
                            </form>
                        </div>
                        <div class="col-12 col-lg-4">
                            <h6 class="fw-semibold">Ministry Visibility</h6>
                            <p class="text-muted small">Choose whether guest visitors can see ministry leader names.</p>
                            <form method="POST">
                                <input type="hidden" name="action" value="update_ministry_display">
                                <input type="hidden" name="show_leaders_public" value="0">
                                <div class="form-check form-switch mb-3">
                                    <input
                                        class="form-check-input"
                                        type="checkbox"
                                        id="showLeadersPublicToggle"
                                        name="show_leaders_public"
                                        value="1"
                                        <?= !empty($showLeadersPublic) ? 'checked' : '' ?>
                                    >
                                    <label class="form-check-label" for="showLeadersPublicToggle">
                                        Show leader names to unauthenticated visitors
                                    </label>
                                </div>
                                <p class="small text-muted mb-3">
                                    Signed-in users can always see leader names. Disable to keep leader details private from guests.
                                </p>
                                <button class="btn btn-primary">Save Preference</button>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
            <?php
            break;
        case 'mail_settings':
            ?>
            <div class="card shadow-sm h-100">
                <div class="card-body">
                    <h5 class="card-title">Email (SMTP) Settings</h5>
                    <p class="text-muted">Configure how the site sends email.</p>
                    <form method="POST">
                        <input type="hidden" name="action" value="update_mail">
                        <div class="mb-3">
                            <label class="form-label">SMTP Host</label>
                            <input type="text" name="mail_host" class="form-control" value="<?= htmlspecialchars($mail['host'] ?? '') ?>" required>
                        </div>
                        <div class="row g-3">
                            <div class="col-md-4">
                                <label class="form-label">Port</label>
                                <input type="number" name="mail_port" class="form-control" value="<?= htmlspecialchars($mail['port'] ?? 587) ?>" min="1" required>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label">Encryption</label>
                                <select name="mail_encryption" class="form-select">
                                    <?php $enc = strtolower($mail['encryption'] ?? ''); ?>
                                    <option value="" <?= $enc === '' ? 'selected' : '' ?>>None</option>
                                    <option value="tls" <?= $enc === 'tls' ? 'selected' : '' ?>>TLS</option>
                                    <option value="ssl" <?= $enc === 'ssl' ? 'selected' : '' ?>>SSL</option>
                                </select>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label">Debug Level</label>
                                <input type="number" name="mail_debug" class="form-control" min="0" max="4" value="<?= htmlspecialchars($mail['debug'] ?? 0) ?>">
                            </div>
                        </div>
                        <div class="mb-3 mt-3">
                            <label class="form-label">SMTP Username</label>
                            <input type="text" name="mail_username" class="form-control" value="<?= htmlspecialchars($mail['username'] ?? '') ?>">
                        </div>
                        <div class="mb-3">
                            <label class="form-label">SMTP Password</label>
                            <div class="input-group">
                                <input type="password" name="mail_password" id="mailPassword" class="form-control" value="<?= htmlspecialchars($mail['password'] ?? '') ?>">
                                <button type="button" class="btn btn-outline-secondary" id="toggleMailPassword">Show</button>
                            </div>
                        </div>
                        <div class="form-check form-switch mb-3">
                            <input class="form-check-input" type="checkbox" id="mailAuth" name="mail_auth" value="1" <?= !empty($mail['auth']) ? 'checked' : '' ?>>
                            <label class="form-check-label" for="mailAuth">SMTP Authentication Required</label>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">From Email</label>
                            <input type="email" name="mail_from_email" class="form-control" value="<?= htmlspecialchars($mail['from_email'] ?? '') ?>" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">From Name</label>
                            <input type="text" name="mail_from_name" class="form-control" value="<?= htmlspecialchars($mail['from_name'] ?? '') ?>">
                        </div>
            <button class="btn btn-primary">Save Mail Settings</button>
            <button type="button" class="btn btn-outline-secondary ms-2" data-test-email>Send Test Email</button>
            <div class="mt-3 alert d-none" data-test-email-result></div>
          </form>
        </div>
            </div>
            <?php
            break;
        case 'timezone':
            ?>
            <div class="card shadow-sm h-100">
                <div class="card-body">
                    <h5 class="card-title">Application Time Zone</h5>
                    <p class="text-muted">
                        Choose the default time zone for ministry events, calendar entries, and other date/time calculations.
                    </p>
                    <form method="POST">
                        <input type="hidden" name="action" value="update_timezone">
                        <div class="mb-3">
                            <label class="form-label" for="timezoneSelect">Time Zone</label>
                            <select name="app_timezone" id="timezoneSelect" class="form-select" required>
                                <?php foreach ($timezoneOptions as $tz): ?>
                                    <option value="<?= htmlspecialchars($tz) ?>" <?= $tz === $currentTimezone ? 'selected' : '' ?>>
                                        <?= htmlspecialchars($tz) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <p class="small text-muted">
                            Updating the time zone affects new events immediately. Existing events keep their stored times unless edited.
                        </p>
                        <button class="btn btn-primary">Save Time Zone</button>
                    </form>
                </div>
            </div>
            <?php
            break;
        case 'prayer_notifications':
            ?>
            <div class="card shadow-sm h-100">
                <div class="card-body">
                    <h5 class="card-title">Prayer Request Notifications</h5>
                    <p class="text-muted small mb-3">
                        Specify the email address that should receive prayer requests submitted from the home page modal. Leave blank to disable notifications.
                    </p>
                    <form method="POST" class="row g-3">
                        <input type="hidden" name="action" value="update_prayer_email">
                        <div class="col-md-8">
                            <label class="form-label">Notification Email</label>
                            <input type="email" name="prayer_request_email" class="form-control" value="<?= htmlspecialchars($prayerRequestEmail ?? '') ?>">
                        </div>
                        <div class="col-md-4 d-flex align-items-end">
                            <button class="btn btn-primary w-100">
                                <i class="bi bi-envelope-check"></i> Save
                            </button>
                        </div>
                    </form>
                </div>
            </div>
            <?php
            break;
        case 'page':
            ?>
            <div class="card shadow-sm h-100">
                <div class="card-body">
                    <h5 class="card-title">Page</h5>
                    <p class="text-muted">Customize page backgrounds, site buttons, and footer content.</p>
                    <div class="row g-4">
                        <div class="col-12 col-lg-6">
                            <h6 class="fw-semibold">Page Appearance</h6>
                            <p class="text-muted small mb-3">Background colors for public pages and the admin area.</p>
                            <form method="POST" class="mb-4">
                                <input type="hidden" name="action" value="update_background_colors">
                                <div class="mb-3">
                                    <label class="form-label">Main Display Background</label>
                                    <input type="color"
                                           class="form-control form-control-color"
                                           name="main_background_color"
                                           value="<?= htmlspecialchars($mainBackgroundColor ?? '#ffffff') ?>">
                                    <div class="form-text">Applies to the primary content area on public pages.</div>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label">Admin Background Color</label>
                                    <input type="color"
                                           class="form-control form-control-color"
                                           name="admin_background_color"
                                           value="<?= htmlspecialchars($adminBackgroundColor ?? '#f4ebff') ?>">
                                    <div class="form-text">Used on administrative pages.</div>
                                </div>
                                <button class="btn btn-primary">Save Color</button>
                            </form>

                            <h6 class="fw-semibold">Footer Links</h6>
                            <p class="text-muted small mb-3">Set the Facebook link shown with the footer icon.</p>
                            <form method="POST">
                                <input type="hidden" name="action" value="update_footer_links">
                                <div class="mb-3">
                                    <label class="form-label" for="footerFacebookUrl">Facebook Page URL</label>
                                    <input
                                      type="url"
                                      class="form-control"
                                      id="footerFacebookUrl"
                                      name="footer_facebook_url"
                                      placeholder="https://www.facebook.com/your-page"
                                      value="<?= htmlspecialchars($footerFacebookUrl ?? '') ?>"
                                      inputmode="url"
                                    >
                                    <div class="form-text">Use a full URL such as https://www.facebook.com/example. Leave blank to hide the icon.</div>
                                </div>
                                <button class="btn btn-primary">Save Footer Links</button>
                            </form>
                        </div>
                        <div class="col-12 col-lg-6">
                            <h6 class="fw-semibold">Site Buttons</h6>
                            <p class="text-muted small mb-3">Default button background, text color, font, and size.</p>
                            <form method="POST" class="mb-4">
                                <input type="hidden" name="action" value="update_site_buttons">
                                <div class="row g-3">
                                    <div class="col-md-6">
                                        <label class="form-label" for="buttonBackgroundInput">Button Background</label>
                                        <input
                                            type="color"
                                            id="buttonBackgroundInput"
                                            name="button_background"
                                            class="form-control form-control-color"
                                            value="<?= htmlspecialchars($buttonStyle['background'] ?? '#0d6efd') ?>"
                                        >
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label" for="buttonFontColorInput">Font Color</label>
                                        <input
                                            type="color"
                                            id="buttonFontColorInput"
                                            name="button_font_color"
                                            class="form-control form-control-color"
                                            value="<?= htmlspecialchars($buttonStyle['font_color'] ?? '#ffffff') ?>"
                                        >
                                    </div>
                                </div>
                                <div class="row g-3 mt-1">
                                    <div class="col-md-6">
                                        <label class="form-label" for="buttonFontFamilySelect">Font</label>
                                        <select name="button_font_family" id="buttonFontFamilySelect" class="form-select">
                                            <?php foreach ($webSafeFonts as $value => $label): ?>
                                                <option value="<?= htmlspecialchars($value) ?>" <?= ($buttonStyle['font_family'] ?? 'inherit') === $value ? 'selected' : '' ?>>
                                                    <?= htmlspecialchars($label) ?>
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label" for="buttonFontSizeInput">Font Size (px)</label>
                                        <input
                                            type="number"
                                            id="buttonFontSizeInput"
                                            name="button_font_size"
                                            class="form-control"
                                            min="10"
                                            max="48"
                                            value="<?= (int)($buttonStyle['font_size'] ?? 14) ?>"
                                        >
                                    </div>
                                </div>
                                <button class="btn btn-primary mt-3">Save Button Styles</button>
                            </form>

                            <h6 class="fw-semibold">Footer Text</h6>
                            <p class="text-muted small">Customize the left-hand text block shown in the footer. Basic formatting supported.</p>
                            <div class="mb-3">
                                <label class="form-label" for="footerTextTrigger">Footer Text</label>
                                <div
                                  class="form-control"
                                  id="footerTextTrigger"
                                  role="button"
                                  tabindex="0"
                                  data-footer-modal-trigger
                                  aria-label="Edit footer text"
                                  style="min-height: 80px; overflow: auto;"
                                ><?= $footerText ?? 'This is the footer' ?></div>
                                <div class="form-text">Click to edit in the WYSIWYG modal.</div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <?php
            break;
    }
};
?>

<style>
  .settings-card-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(340px, 1fr));
    gap: 1.5rem;
  }
  .settings-card.settings-card-wide {
    grid-column: span 2;
  }
  .settings-card.settings-card-full {
    grid-column: 1 / -1;
    width: 100%;
  }
  @media (max-width: 992px) {
    .settings-card.settings-card-wide {
      grid-column: span 1;
    }
    .settings-card.settings-card-full {
      grid-column: span 1;
    }
  }
  .settings-title {
    background-color: #ffffff;
    display: inline-block;
    padding: 0.35rem 0.75rem;
    border-radius: 0.25rem;
  }
  .settings-card .settings-card-header {
    background: #0a2f6b;
    color: #ffffff;
    margin: -1rem -1rem 1rem -1rem;
    padding: 0.75rem 1rem;
    border-radius: 0.5rem 0.5rem 0 0;
    border: 1px solid rgba(255,255,255,0.6);
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 1rem;
    flex-wrap: wrap;
  }
  .settings-card .settings-card-header .card-title {
    color: #ffffff;
    margin: 0;
    padding: 0;
  }
  .settings-card-order {
    display: flex;
    align-items: center;
    justify-content: flex-end;
    gap: 0.5rem;
    margin: 0;
  }
  .settings-card-order label {
    margin-bottom: 0;
    font-size: 0.9rem;
    color: #ffffff;
  }
  .settings-card-order select {
    width: auto;
  }
</style>

<!-- Footer Text Modal -->
<div class="modal fade" id="footerTextModal" tabindex="-1" aria-labelledby="footerTextModalLabel" aria-hidden="true" data-bs-focus="false">
  <div class="modal-dialog modal-lg modal-dialog-scrollable">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title" id="footerTextModalLabel">Edit Footer Text</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <div class="modal-body">
        <textarea
          class="form-control"
          id="footerTextModalBody"
          rows="10"
          data-footer-wysiwyg
        ></textarea>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
        <button type="button" class="btn btn-primary" id="footerTextModalSave">Save Text</button>
      </div>
    </div>
  </div>
</div>

  <!-- Hidden form to post footer text -->
  <form id="footerTextForm" method="POST" class="d-none">
    <input type="hidden" name="action" value="update_footer_content">
    <textarea name="footer_text" id="footerTextHiddenInput"><?= $footerText ?? 'This is the footer' ?></textarea>
  </form>

<script src="/assets/tinymce/tinymce.min.js?v=<?= filemtime(base_path('public/assets/tinymce/tinymce.min.js')) ?>"></script>

  <div class="container py-5">
  <h2 class="mb-4 settings-title">Site Settings</h2>

  <?php if (!empty($error)): ?>
    <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
  <?php elseif (!empty($success)): ?>
    <div class="alert alert-success"><?= htmlspecialchars($success) ?></div>
  <?php endif; ?>

  <div class="settings-card-grid" data-settings-grid>
    <?php foreach ($cardOrder as $cardId): ?>
      <?php
        $wideCards = ['mail_settings', 'navbar_style', 'visibility', 'session', 'page'];
        $widthClass = in_array($cardId, $wideCards, true) ? 'settings-card-wide' : '';
        if ($cardId === 'pastor_appointment_templates' || $cardId === 'authentication' || $cardId === 'page') {
            $widthClass = 'settings-card-full';
        }
      ?>
      <div class="settings-card <?= $widthClass ?>" data-card-id="<?= htmlspecialchars($cardId) ?>">
        <?php $renderSettingsCard($cardId); ?>
      </div>
    <?php endforeach; ?>
  </div>

  <div class="mt-4">
    <button type="button" class="btn btn-primary" data-save-layout>
      <i class="bi bi-save"></i> Save Panel Order
    </button>
  </div>
</div>

<script>
  (function () {
    const grid = document.querySelector('[data-settings-grid]');
    const saveBtn = document.querySelector('[data-save-layout]');
    if (!grid) return;

    const cards = Array.from(grid.querySelectorAll('.settings-card'));
    const total = cards.length;

    function ensureHeader(card) {
      const body = card.querySelector('.card-body');
      if (!body) return null;
      let header = body.querySelector('.settings-card-header');
      if (!header) {
        header = document.createElement('div');
        header.className = 'settings-card-header';
        body.prepend(header);
      }
      const title = body.querySelector(':scope > h5.card-title');
      if (title && title.parentElement !== header) {
        header.appendChild(title);
      }
      return header;
    }

    function fillOptions(select) {
      select.innerHTML = '';
      for (let i = 1; i <= total; i += 1) {
        const option = document.createElement('option');
        option.value = String(i);
        option.textContent = `Position ${i}`;
        select.appendChild(option);
      }
    }

    function refreshSelections() {
      const currentCards = Array.from(grid.querySelectorAll('.settings-card'));
      currentCards.forEach((card, index) => {
        const select = card.querySelector('[data-card-order]');
        if (select) {
          select.value = String(index + 1);
        }
      });
    }

    function moveCard(card, newIndex) {
      const otherCards = Array.from(grid.querySelectorAll('.settings-card')).filter((c) => c !== card);
      const targetIndex = Math.min(Math.max(newIndex, 0), otherCards.length);
      const reference = otherCards[targetIndex];
      if (reference) {
        grid.insertBefore(card, reference);
      } else {
        grid.appendChild(card);
      }
      refreshSelections();
    }

    function createOrderControl(card, index) {
      const wrapper = document.createElement('div');
      wrapper.className = 'settings-card-order';

      const label = document.createElement('label');
      label.className = 'form-label small';
      label.textContent = 'Panel Position';
      label.setAttribute('aria-label', 'Panel position');

      const select = document.createElement('select');
      select.className = 'form-select form-select-sm';
      select.setAttribute('data-card-order', '');

      fillOptions(select);
      select.value = String(index + 1);

      wrapper.appendChild(label);
      wrapper.appendChild(select);

      const header = ensureHeader(card);
      if (header) {
        header.appendChild(wrapper);
      } else {
        const body = card.querySelector('.card-body') || card;
        body.appendChild(wrapper);
      }

      select.addEventListener('change', () => {
        const desired = parseInt(select.value, 10);
        if (Number.isNaN(desired)) return;
        moveCard(card, desired - 1);
      });
    }

    cards.forEach((card, index) => {
      createOrderControl(card, index);
    });

    saveBtn?.addEventListener('click', () => {
      const order = Array.from(grid.querySelectorAll('.settings-card'))
        .map((card) => card.dataset.cardId)
        .filter(Boolean);
      if (!order.length) return;
      saveBtn.disabled = true;
      fetch('/admin/settings/layout', {
        method: 'POST',
        headers: {
          'Content-Type': 'application/json',
          'X-Requested-With': 'XMLHttpRequest'
        },
        body: JSON.stringify({ order })
      })
        .catch(() => {
          alert('Unable to save the layout right now. Please try again.');
        })
        .finally(() => {
          saveBtn.disabled = false;
        });
    });

    // Footer text WYSIWYG sync
    const footerModal = document.getElementById('footerTextModal');
    const footerModalBody = document.getElementById('footerTextModalBody');
    const footerModalSave = document.getElementById('footerTextModalSave');
    const footerTextTrigger = document.querySelector('[data-footer-modal-trigger]');
    const footerTextDisplay = footerTextTrigger;
    const hiddenFooterInput = document.getElementById('footerTextHiddenInput');
    const footerForm = document.getElementById('footerTextForm');
    const footerEditorId = 'footerTextModalBody';
    const footerModalEl = footerModal;

    function getHiddenFooterValue() {
      return hiddenFooterInput?.value || '';
    }

    function ensureFooterEditor(initialHtml = '') {
      if (!window.tinymce) {
        return Promise.resolve(null);
      }
      const existing = tinymce.get(footerEditorId);
      if (existing) {
        existing.setContent(initialHtml);
        existing.focus();
        return Promise.resolve(existing);
      }
      return tinymce.init({
        selector: '#footerTextModalBody',
        base_url: '/assets/tinymce',
        suffix: '.min',
        license_key: 'gpl',
        menubar: true,
        plugins: 'advlist anchor autolink charmap code codesample emoticons fullscreen help image link lists media preview searchreplace table visualblocks visualchars wordcount',
        toolbar: 'undo redo | blocks | bold italic underline strikethrough | alignleft aligncenter alignright alignjustify | outdent indent | bullist numlist checklist | link image media table | forecolor backcolor removeformat | subscript superscript | charmap emoticons | searchreplace | fullscreen preview code help',
        toolbar_mode: 'wrap',
        height: 420,
        branding: false,
        setup: (editor) => {
          editor.on('init', () => {
            editor.setContent(initialHtml);
          });
        },
      }).then((editors) => {
        const ed = editors && editors[0];
        if (ed) {
          ed.focus();
        }
        return ed || null;
      });
    }

    function destroyFooterEditor() {
      if (window.tinymce) {
        const inst = tinymce.get(footerEditorId);
        if (inst) {
          inst.save();
          inst.destroy();
        }
      }
    }

    function setFooterEditorContent(html) {
      if (window.tinymce) {
        const inst = tinymce.get(footerEditorId);
        if (inst) {
          inst.setContent(html);
          inst.focus();
          return;
        }
      }
      if (footerModalBody) {
        footerModalBody.value = html;
        footerModalBody.readOnly = false;
        footerModalBody.removeAttribute('disabled');
        footerModalBody.style.pointerEvents = 'auto';
      }
    }

    function getFooterEditorContent() {
      if (window.tinymce) {
        const inst = tinymce.get(footerEditorId);
        if (inst) {
          return inst.getContent();
        }
      }
      return footerModalBody?.value || '';
    }

    function showFooterModal() {
      if (!footerModal || !footerModalBody) return;
      footerModalBody.classList.add('d-none');
      ensureFooterEditor(getHiddenFooterValue());
      const modal = new bootstrap.Modal(footerModal);
      modal.show();
      const inst = window.tinymce?.get(footerEditorId);
      if (!inst) {
        footerModalBody.focus();
      }
    }

    function syncFooterToPage(html) {
      if (hiddenFooterInput) hiddenFooterInput.value = html;
      if (footerTextDisplay) footerTextDisplay.innerHTML = html;
    }

    footerTextTrigger?.addEventListener('click', showFooterModal);
    footerTextTrigger?.addEventListener('keydown', (e) => {
      if (e.key === 'Enter' || e.key === ' ') {
        e.preventDefault();
        showFooterModal();
      }
    });

    footerModalSave?.addEventListener('click', () => {
      if (!footerModalBody || !footerForm) return;
      if (window.tinymce) {
        tinymce.triggerSave();
      }
      const content = getFooterEditorContent().trim();
      syncFooterToPage(content);
      footerForm.submit();
      const modal = bootstrap.Modal.getInstance(footerModal);
      modal?.hide();
    });

    footerModalEl?.addEventListener('hidden.bs.modal', () => {
      destroyFooterEditor();
      footerModalBody?.classList.remove('d-none');
    });
  })();
</script>
<script>
  (function () {
    const buttons = document.querySelectorAll('[data-test-email]');
    if (!buttons.length) {
      return;
    }

    buttons.forEach((button) => {
      button.addEventListener('click', function () {
        const form = button.closest('form');
        if (!form) {
          return;
        }
        const resultEl = form.querySelector('[data-test-email-result]');
        const formData = new FormData(form);
        const payload = Object.fromEntries(formData.entries());
        button.disabled = true;
        if (resultEl) {
          resultEl.classList.add('d-none');
          resultEl.textContent = '';
        }

        fetch('/admin/email/test', {
          method: 'POST',
          headers: {
            'Content-Type': 'application/json',
            'X-Requested-With': 'XMLHttpRequest'
          },
          body: JSON.stringify(payload)
        })
          .then((response) => response.json().then((data) => ({ ok: response.ok, data })))
          .then(({ ok, data }) => {
            if (!resultEl) {
              return;
            }
            resultEl.classList.remove('d-none', 'alert-success', 'alert-danger');
            if (ok) {
              resultEl.classList.add('alert-success');
              resultEl.textContent = 'Test email sent successfully.';
            } else {
              resultEl.classList.add('alert-danger');
              resultEl.textContent = data?.error ?? 'Unable to send test email.';
            }
          })
          .catch(() => {
            if (resultEl) {
              resultEl.classList.remove('d-none');
              resultEl.classList.add('alert-danger');
              resultEl.textContent = 'Unable to send test email.';
            }
          })
          .finally(() => {
            button.disabled = false;
          });
      });
    });
  })();
</script>
<script>
  document.addEventListener('DOMContentLoaded', function () {
    const input = document.getElementById('mailPassword');
    const toggle = document.getElementById('toggleMailPassword');
    if (!input || !toggle) return;
    toggle.addEventListener('click', () => {
      const isHidden = input.type === 'password';
      input.type = isHidden ? 'text' : 'password';
      toggle.textContent = isHidden ? 'Hide' : 'Show';
    });
  });
</script>
<script>
  // Preserve scroll position after saving settings
  (function () {
    const scrollKey = 'admin_settings_scroll';
    const forms = document.querySelectorAll('form');
    forms.forEach(form => {
      form.addEventListener('submit', () => {
        localStorage.setItem(scrollKey, String(window.scrollY));
      });
    });
    const stored = localStorage.getItem(scrollKey);
    if (stored !== null) {
      localStorage.removeItem(scrollKey);
      const pos = parseInt(stored, 10);
      if (!Number.isNaN(pos)) {
        window.scrollTo({ top: Math.max(pos - 20, 0), behavior: 'auto' });
      }
    }
  })();
</script>
