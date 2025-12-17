<?php
/**
 * This file is part of the Liberty Baptist application.
 *
 * This code was generated with the help and grace of God.
 *
 * @package  App\\Views
 * @brief    View for navbar.
 */
/**
 * @var App\Core\Request $request
 * @var App\Core\Auth $auth
 * @var array|null $currentUser
 * @var array $navItems
 */

$currentPath = trim($request->uri(), '/');
$webSafeFonts = [
    'inherit',
    'Arial, sans-serif',
    '"Helvetica Neue", Helvetica, Arial, sans-serif',
    '"Times New Roman", serif',
    'Georgia, serif',
    '"Courier New", monospace',
    'Tahoma, sans-serif',
    '"Trebuchet MS", sans-serif',
    'Verdana, sans-serif',
    '"Lucida Console", monospace',
    '"Palatino Linotype", serif',
];
$sanitizeColor = function (?string $value, string $default): string {
    if (is_string($value) && preg_match('/^#[0-9A-Fa-f]{6}$/', $value)) {
        return strtoupper($value);
    }
    return $default;
};
$navbarBgStart = $sanitizeColor($settings->get('navbar_background_start', '#0D6EFD'), '#0D6EFD');
$navbarBgEnd = $sanitizeColor($settings->get('navbar_background_end', '#6610F2'), '#6610F2');
$navbarMenuBg = $sanitizeColor($settings->get('navbar_menu_background', $navbarBgStart), $navbarBgStart);
$navbarUseGradient = (bool)$settings->get('navbar_use_gradient', true);
$navbarFontColor = $sanitizeColor($settings->get('navbar_font_color', '#FFFFFF'), '#FFFFFF');
$navbarFontFamily = (string)$settings->get('navbar_font_family', 'inherit');
$navbarFontSize = (int)$settings->get('navbar_font_size', 14);
$navbarFontBold = (bool)$settings->get('navbar_font_bold', false);
$navbarFontItalic = (bool)$settings->get('navbar_font_italic', false);
$navbarFontUnderline = (bool)$settings->get('navbar_font_underline', false);
$navbarHoverColor = $sanitizeColor($settings->get('navbar_hover_color', '#E0E0E0'), '#E0E0E0');
$navbarActiveColor = $sanitizeColor($settings->get('navbar_active_color', '#FFD700'), '#FFD700');
if (!in_array($navbarFontFamily, $webSafeFonts, true)) {
    $navbarFontFamily = 'inherit';
}
$navStyleParts = [];
$navStyleParts[] = $navbarUseGradient
    ? "background-image: linear-gradient(90deg, {$navbarBgStart}, {$navbarBgEnd});"
    : "background-color: {$navbarMenuBg};";
$navStyleParts[] = "color: {$navbarFontColor};";
if ($navbarFontFamily !== 'inherit') {
    $navStyleParts[] = "font-family: {$navbarFontFamily};";
}
$navbarInlineStyle = implode(' ', $navStyleParts);
$roleColorMap = [];
if (!empty($roleStyles) && is_array($roleStyles)) {
    $roleColorMap = array_change_key_case($roleStyles, CASE_LOWER);
}
?>
<style>
  .navbar-custom {
    --bs-navbar-color: <?= $navbarFontColor ?>;
    --bs-navbar-hover-color: <?= $navbarFontColor ?>;
    --bs-navbar-active-color: <?= $navbarFontColor ?>;
    --bs-navbar-brand-color: <?= $navbarFontColor ?>;
    --bs-navbar-brand-hover-color: <?= $navbarFontColor ?>;
    --bs-navbar-toggler-border-color: <?= $navbarFontColor ?>;
  }
  .navbar-custom .navbar-brand,
  .navbar-custom .nav-link,
  .navbar-custom .navbar-text,
  .navbar-custom .btn {
    color: <?= $navbarFontColor ?>;
    font-size: <?= max(8, min(48, $navbarFontSize)) ?>px;
    font-weight: <?= $navbarFontBold ? '700' : '500' ?>;
    font-style: <?= $navbarFontItalic ? 'italic' : 'normal' ?>;
    text-decoration: <?= $navbarFontUnderline ? 'underline' : 'none' ?>;
  }
  .navbar-custom .navbar-brand:hover,
  .navbar-custom .nav-link:hover {
    opacity: 0.85;
    color: <?= $navbarHoverColor ?>;
  }
  .navbar-custom .nav-link.active {
    color: <?= $navbarActiveColor ?> !important;
  }
  .navbar-custom .dropdown-item:hover,
  .navbar-custom .dropdown-item:focus {
    color: <?= $navbarHoverColor ?>;
  }
  .navbar-custom .dropdown-item.active {
    color: <?= $navbarActiveColor ?>;
  }
  .navbar-custom .btn-outline-secondary,
  .navbar-custom .btn-outline-primary,
  .navbar-custom .btn-outline-danger {
    border-color: rgba(255,255,255,0.4);
  }
  .navbar-custom .btn-outline-secondary:hover,
  .navbar-custom .btn-outline-primary:hover,
  .navbar-custom .btn-outline-danger:hover {
    border-color: <?= $navbarFontColor ?>;
    color: <?= $navbarFontColor ?>;
  }
  .navbar-custom .user-pill {
    border: 1px solid rgba(255,255,255,0.3);
    font-weight: 600;
  }
  .navbar-custom .updates-launcher-icon {
    font-size: 1.44em;
  }
  .navbar-custom .updates-count {
    font-size: 1.44em;
    font-weight: 600;
    line-height: 1;
    color: <?= $navbarFontColor ?>;
  }
  .navbar-custom .updates-launcher-btn {
    background-color: #fff3cd;
    color: #000000;
    border-color: #ffe69c;
  }
  .navbar-custom .updates-launcher-btn:hover,
  .navbar-custom .updates-launcher-btn:focus {
    background-color: #ffe69c;
    color: #000000;
    border-color: #ffd24d;
  }
  .navbar-custom .updates-launcher-btn .updates-launcher-icon,
  .navbar-custom .updates-launcher-btn .updates-count {
    color: #000000;
  }
  .navbar-custom .nav-actions {
    padding-bottom: 10px;
  }
  .navbar-custom .nav-auth-btn {
    box-shadow: 0 3px 8px rgba(0,0,0,0.25);
  }
  .pastor-alert-icon {
    position: relative;
    animation: bellPulse 1s ease-in-out infinite;
    color: #ffc107;
  }
  
  

  
  
  /* Tighten navbar height and link padding */
  .navbar-custom {
    /*padding-top: 0.1rem;
    padding-bottom: 0.1rem;*/
    padding-top: 0.2px;
    padding-bottom: 0.2px;
  }
  .navbar-custom .navbar-nav .nav-link {
    /*padding-top: 0.25rem;
    padding-bottom: 0.25rem;*/
    padding-top: 0.2px;
    padding-bottom: 0.2px;
  }
  .navbar-custom .navbar-brand {
    padding-top: 1px;
    padding-bottom: 1px;
  }








  @keyframes bellPulse {
    0% { transform: scale(1); }
    50% { transform: scale(1.15); }
    100% { transform: scale(1); }
  }
</style>
<nav class="navbar navbar-expand-lg border-bottom shadow-sm sticky-top navbar-custom" style="<?= htmlspecialchars($navbarInlineStyle) ?>">
  <div class="container-fluid d-flex flex-column" style="gap: 0;">
    <?php
      $brandStyle = '';
      if (!empty($siteTitleFont) && $siteTitleFont !== 'inherit') {
          $brandStyle .= 'font-family:' . $siteTitleFont . ';';
      }
      if (!empty($siteTitleFontSize)) {
          $brandStyle .= 'font-size:' . (int)$siteTitleFontSize . 'px;';
      }
      if (!empty($siteTitleFontColor)) {
          $brandStyle .= 'color:' . htmlspecialchars($siteTitleFontColor) . ';';
      }
      if (!empty($settings->get('site_title_bold'))) {
          $brandStyle .= 'font-weight:700;';
      }
      if (!empty($settings->get('site_title_italic'))) {
          $brandStyle .= 'font-style:italic;';
      }
      if (!empty($settings->get('site_title_underline'))) {
          $brandStyle .= 'text-decoration:underline;';
      }
    ?>
    <div class="d-flex w-100 justify-content-between align-items-center">
      <a class="navbar-brand fw-bold mb-0" href="/" style="<?= htmlspecialchars($brandStyle) ?>">
        <?= htmlspecialchars($appName ?? 'My PHP Site') ?>
      </a>

      <button class="navbar-toggler" type="button" data-bs-toggle="collapse"
              data-bs-target="#mainNavbar" aria-controls="mainNavbar"
              aria-expanded="false" aria-label="Toggle navigation">
        <span class="navbar-toggler-icon"></span>
      </button>
    </div>

    <div class="collapse navbar-collapse w-100" id="mainNavbar">
      <ul class="navbar-nav me-auto mb-2 mb-lg-0">
        <?php foreach ($navItems as $item): ?>
          <?php
            $href = $item['url'] ?: '#';
            $isActive = trim($href, '/') === $currentPath || ($href === '/' && $currentPath === '');
          ?>
          <?php if (empty($item['children'])): ?>
            <li class="nav-item">
              <a class="nav-link <?= $isActive ? 'active fw-semibold text-primary' : ''; ?>"
                 href="<?= htmlspecialchars($href); ?>">
                <?php if (!empty($item['icon'])): ?>
                  <i class="bi <?= htmlspecialchars($item['icon']); ?>"></i>
                <?php endif; ?>
                <?= htmlspecialchars($item['title'] ?? '') ?>
              </a>
            </li>
          <?php else: ?>
            <li class="nav-item dropdown">
              <a class="nav-link dropdown-toggle <?= $isActive ? 'active fw-semibold text-primary' : ''; ?>"
                 href="#" id="dropdown-<?= $item['id']; ?>" role="button"
                 data-bs-toggle="dropdown" aria-expanded="false">
                <?php if (!empty($item['icon'])): ?>
                  <i class="bi <?= htmlspecialchars($item['icon']); ?>"></i>
                <?php endif; ?>
                <?= htmlspecialchars($item['title'] ?? '') ?>
              </a>
              <?php
                $childChunks = array_chunk($item['children'], 10);
                $hasMultiColumn = count($childChunks) > 1;
              ?>
              <ul class="dropdown-menu <?= $hasMultiColumn ? 'p-0' : '' ?>" aria-labelledby="dropdown-<?= $item['id']; ?>">
                <?php if ($hasMultiColumn): ?>
                  <li>
                    <div class="px-3 py-2">
                      <div class="row g-3 flex-nowrap">
                        <?php foreach ($childChunks as $chunk): ?>
                          <div class="col-auto">
                            <ul class="list-unstyled mb-0">
                              <?php foreach ($chunk as $child): ?>
                                <?php
                                  $childHref = $child['url'] ?: '#';
                                  $childActive = trim($childHref, '/') === $currentPath;
                                ?>
                                <li>
                                  <a class="dropdown-item <?= $childActive ? 'active fw-semibold' : ''; ?>"
                                     href="<?= htmlspecialchars($childHref); ?>">
                                    <?php if (!empty($child['icon'])): ?>
                                      <i class="bi <?= htmlspecialchars($child['icon']); ?> me-1"></i>
                                    <?php endif; ?>
                                    <?= htmlspecialchars($child['title'] ?? '') ?>
                                  </a>
                                </li>
                              <?php endforeach; ?>
                            </ul>
                          </div>
                        <?php endforeach; ?>
                      </div>
                    </div>
                  </li>
                <?php else: ?>
                  <?php foreach ($item['children'] as $child): ?>
                    <?php
                      $childHref = $child['url'] ?: '#';
                      $childActive = trim($childHref, '/') === $currentPath;
                    ?>
                    <li>
                      <a class="dropdown-item <?= $childActive ? 'active fw-semibold' : ''; ?>"
                         href="<?= htmlspecialchars($childHref); ?>">
                        <?php if (!empty($child['icon'])): ?>
                          <i class="bi <?= htmlspecialchars($child['icon']); ?> me-1"></i>
                        <?php endif; ?>
                        <?= htmlspecialchars($child['title'] ?? '') ?>
                      </a>
                    </li>
                  <?php endforeach; ?>
                <?php endif; ?>
              </ul>
            </li>
          <?php endif; ?>
        <?php endforeach; ?>
      </ul>

      <div class="d-flex flex-wrap align-items-center gap-2 nav-actions">
        <?php if ($auth->isAuthenticated() && $currentUser): ?>
          <?php
            $roleNames = $auth->getUserRoles($currentUser['id']);
            $roleSlugs = array_map('strtolower', $roleNames);
            $showAccountRequests = ($pendingAccountRequests ?? 0) > 0
              && (in_array('administrator', $roleSlugs, true)
                  || in_array('pastor', $roleSlugs, true)
                  || in_array('secretary', $roleSlugs, true)
                  || in_array('super-admin', $roleSlugs, true)
                  || in_array('grant_user_access', $roleSlugs, true));
            $badgeBg = '#0D6EFD';
            $badgeText = '#FFFFFF';
            foreach ($roleNames as $roleName) {
                $slug = strtolower($roleName);
                if (isset($roleColorMap[$slug])) {
                    $bgCandidate = $sanitizeColor($roleColorMap[$slug]['bg'] ?? '#0D6EFD', '#0D6EFD');
                    $textCandidate = $sanitizeColor($roleColorMap[$slug]['text'] ?? '#FFFFFF', '#FFFFFF');
                    $badgeBg = $bgCandidate;
                    $badgeText = $textCandidate;
                    break;
                }
            }
          ?>
          <?php
            $pendingPastor = (int)($pendingPastorAppointments ?? 0);
            $isPastorRole = in_array('pastor', $roleSlugs, true);
          ?>
          <button
            type="button"
            class="btn btn-outline-light btn-sm d-flex align-items-center gap-1"
            data-bs-toggle="modal"
            data-bs-target="#footerPrayerModal"
            title="Submit a prayer request"
          >
            <i class="bi bi-journal-medical"></i>
            <span>Prayer Request</span>
          </button>
          <a
            href="/pastor/appointments/pending"
            class="pastor-alert-icon text-decoration-none position-relative <?= $isPastorRole && $pendingPastor > 0 ? '' : 'd-none' ?>"
            data-pastor-alert
            data-count="<?= (int)$pendingPastor ?>"
            title="Pending appointment requests"
            role="button"
            aria-label="You have <?= (int)$pendingPastor ?> pending appointment requests"
          >
            <i class="bi bi-bell-fill fs-5" aria-hidden="true"></i>
            <span class="badge rounded-pill bg-danger text-white position-absolute top-0 start-100 translate-middle" data-pastor-alert-count>
              <?= (int)$pendingPastor ?>
            </span>
          </a>
          <?php if ($showAccountRequests): ?>
            <a href="/admin/account-requests"
               class="btn btn-sm btn-warning d-flex align-items-center gap-1"
               title="Pending account requests">
              <i class="bi bi-person-arms-up"></i>
              <span><?= (int)$pendingAccountRequests ?></span>
            </a>
          <?php endif; ?>
          <div id="sessionCountdownBar" class="text-warning small fw-semibold d-none" style="flex-basis: 100%; order: -1;">
            Session ends in <span id="sessionCountdownText">05:00</span>
          </div>
          <?php if (!empty($sidebarUpdates)): ?>
            <?php
              $updatesDismissedFlag = !empty($updatesDismissed);
              $recentCount = (int)($sidebarUpdatesRecentCount ?? 0);
            ?>
            <button
              type="button"
              class="btn btn-sm updates-launcher-btn d-flex align-items-center gap-2 <?= $updatesDismissedFlag ? '' : 'd-none' ?>"
              data-show-updates
              title="Show latest pastoral updates"
            >
              <i class="bi bi-person-arms-up updates-launcher-icon"></i>
              <span class="updates-count" data-updates-count data-initial-count="<?= $recentCount ?>">
                <?= $recentCount ?>
              </span>
            </button>
          <?php endif; ?>
          <a
            href="/profile"
            class="text-decoration-none"
            title="View profile"
          >
            <span class="user-pill d-inline-flex align-items-center gap-2 px-3 py-2 rounded-pill"
                  style="background-color: <?= htmlspecialchars($badgeBg) ?>; color: <?= htmlspecialchars($badgeText) ?>;">
              <i class="bi bi-person-circle"></i>
              <span><?= htmlspecialchars($currentUser['username'] ?? '') ?></span>
            </span>
          </a>
          <?php
          $twoFactorMode = strtolower((string)($settings->get('two_factor_mode', 'off') ?? 'off'));
          $forceTwoFactor = (bool)$settings->get('force_two_factor', false);
          if ($forceTwoFactor || in_array($twoFactorMode, ['optional', 'required'], true)): ?>
            <a href="/two-factor/setup" class="btn btn-outline-secondary btn-sm">
              <i class="bi bi-shield-lock"></i> 2FA
            </a>
          <?php endif; ?>
          <a href="/logout" class="btn btn-outline-danger btn-sm nav-auth-btn">
            <i class="bi bi-box-arrow-right"></i> Logout
          </a>
        <?php else: ?>
          <a href="/login" class="btn btn-outline-primary btn-sm nav-auth-btn">
            <i class="bi bi-box-arrow-in-right"></i> Login
          </a>
        <?php endif; ?>
      </div>
    </div>
  </div>
</nav>
