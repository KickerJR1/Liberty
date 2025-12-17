<?php
/**
 * This file is part of the Liberty Baptist application.
 *
 * This code was generated with the help and grace of God.
 *
 * @package  App\\Views
 * @brief    View for main.
 */
/**
 * @var string $appName
 * @var string $content
 * @var array $banner
 * @var array $navItems
 * @var array|null $currentUser
 */
?><!DOCTYPE html>
<html lang="en">
<?php
  $appearance = $userAppearance ?? [];
  $sanitizeHex = function (?string $value, string $default = '#ffffff'): string {
      if (is_string($value) && preg_match('/^#[0-9A-Fa-f]{6}$/', $value)) {
          return strtoupper($value);
      }
      return $default;
  };
  $invertHex = function (string $hex): string {
      $hex = ltrim($hex, '#');
      if (strlen($hex) !== 6) {
          return '#000000';
      }
      $r = 255 - hexdec(substr($hex, 0, 2));
      $g = 255 - hexdec(substr($hex, 2, 2));
      $b = 255 - hexdec(substr($hex, 4, 2));
      return sprintf('#%02X%02X%02X', $r, $g, $b);
  };
  $titleTextColor = function (string $hex): string {
      $hex = ltrim($hex, '#');
      if (strlen($hex) !== 6) {
          return '#000000';
      }
      $r = hexdec(substr($hex, 0, 2));
      $g = hexdec(substr($hex, 2, 2));
      $b = hexdec(substr($hex, 4, 2));
      $yiq = (($r * 299) + ($g * 587) + ($b * 114)) / 1000;
      return ($yiq >= 128) ? '#000000' : '#FFFFFF';
  };
  $adminBg = $sanitizeHex($adminBackgroundColor ?? '#f4ebff', '#f4ebff');
  $adminTitleBg = $invertHex($adminBg);
  $adminTitleColor = $titleTextColor($adminTitleBg);
  $bodyClasses = [];
  if (!empty($isAdminPage)) {
      $bodyClasses[] = 'admin-layout';
  }
  if (!empty($appearance['high_contrast'])) {
      $bodyClasses[] = 'pref-high-contrast';
  }
  if (!empty($appearance['highlight_links'])) {
      $bodyClasses[] = 'pref-highlight-links';
  }
  if (!empty($appearance['dyslexic_font'])) {
      $bodyClasses[] = 'pref-dyslexic';
  }
  if (!empty($appearance['reduce_motion'])) {
      $bodyClasses[] = 'pref-reduce-motion';
  }
  if (!empty($appearance['extra_spacing'])) {
      $bodyClasses[] = 'pref-extra-spacing';
  }
  if (!empty($appearance['show_focus_outline'])) {
      $bodyClasses[] = 'pref-focus-outline';
  }
  if (!empty($appearance['custom_colors']) && (!empty($appearance['background_color']) || !empty($appearance['font_color']))) {
      $bodyClasses[] = 'pref-user-colors';
  }
  if (!empty($appearance['font_size']) && (int)$appearance['font_size'] !== 16) {
      $bodyClasses[] = 'pref-font-size';
  }
  if (!empty($appearance['line_height']) && abs($appearance['line_height'] - 1.5) > 0.01) {
      $bodyClasses[] = 'pref-line-height';
  }
  $bodyClassAttr = implode(' ', array_filter(array_unique($bodyClasses)));
  $customVars = [];
  if (!empty($appearance['custom_colors']) && !empty($appearance['background_color'])) {
      $customVars[] = "--user-bg-color: {$appearance['background_color']};";
  }
  if (!empty($appearance['custom_colors']) && !empty($appearance['font_color'])) {
      $customVars[] = "--user-font-color: {$appearance['font_color']};";
  }
  if (!empty($appearance['font_size']) && (int)$appearance['font_size'] !== 16) {
      $customVars[] = "--user-font-size: {$appearance['font_size']}px;";
  }
  if (!empty($appearance['line_height']) && abs($appearance['line_height'] - 1.5) > 0.01) {
      $customVars[] = "--user-line-height: " . (float)$appearance['line_height'] . ";";
  }
  if (!empty($appearance['font_family']) && $appearance['font_family'] !== 'inherit') {
      $customVars[] = "--user-font-family: {$appearance['font_family']};";
  }
?>
<head>
  <meta charset="UTF-8">
  <meta http-equiv="X-UA-Compatible" content="IE=edge">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="csrf-token" content="<?= htmlspecialchars($csrfToken) ?>">
  <?php $siteTitleHead = $settings->get('site_title', $appName ?? ''); ?>
  <title><?= htmlspecialchars($siteTitleHead ?: $appName) ?></title>
  <link href="/assets/css/bootstrap.min.css?v=<?= filemtime(base_path('public/assets/css/bootstrap.min.css')) ?>" rel="stylesheet">
  <link href="/assets/bootstrap-icons/bootstrap-icons.css?v=<?= filemtime(base_path('public/assets/bootstrap-icons/bootstrap-icons.css')) ?>" rel="stylesheet">
  <link href="/assets/css/style.css?v=<?= filemtime(base_path('public/assets/css/style.css')) ?>" rel="stylesheet">
  <?php if (!empty($appearance['dyslexic_font'])): ?>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Atkinson+Hyperlegible:wght@400;700&display=swap" rel="stylesheet">
  <?php endif; ?>
  <style>
    :root {
      --site-btn-bg: <?= htmlspecialchars($siteButtonBackground ?? '#0d6efd') ?>;
      --site-btn-color: <?= htmlspecialchars($siteButtonFontColor ?? '#ffffff') ?>;
      --site-btn-font: <?= htmlspecialchars($siteButtonFontFamily ?? 'inherit') ?>;
      --site-btn-size: <?= isset($siteButtonFontSize) ? (int)$siteButtonFontSize . 'px' : '14px' ?>;
      --admin-bg-color: <?= htmlspecialchars($adminBackgroundColor ?? '#f4ebff') ?>;
      --main-bg-color: <?= htmlspecialchars($mainBackgroundColor ?? '#ffffff') ?>;
    }
    <?php if (!empty($customVars)): ?>
      :root {
        <?= implode('', $customVars) ?>
      }
    <?php endif; ?>
    <?php if (!empty($isAdminPage)): ?>
      :root {
        --admin-title-bg: <?= htmlspecialchars($adminTitleBg) ?>;
        --admin-title-color: <?= htmlspecialchars($adminTitleColor) ?>;
      }
      body.admin-layout .page-title,
      body.admin-layout h1.page-title,
      body.admin-layout h2.page-title,
      body.admin-layout h3.page-title,
      body.admin-layout .main-content > h1:first-of-type,
      body.admin-layout .main-content > h2:first-of-type,
      body.admin-layout .main-content > h3:first-of-type {
        background: var(--admin-title-bg);
        color: var(--admin-title-color);
        display: inline-block;
        padding: 0.6rem 1rem;
        border-radius: 8px;
        margin-bottom: 1.25rem;
        box-shadow: 0 2px 6px rgba(0, 0, 0, 0.08);
      }
    <?php endif; ?>
  </style>
</head>
<body class="<?= htmlspecialchars(trim($bodyClassAttr)) ?>">
  <a class="skip-link" href="#mainContent">Skip to main content</a>
  <script>
    (function () {
      document.addEventListener('DOMContentLoaded', function () {
        const token = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
        window.csrfToken = token;
        function ensureFormToken(form) {
          const method = (form.getAttribute('method') || 'GET').toUpperCase();
          if (method !== 'POST') {
            return;
          }
          if (form.querySelector('input[name="_token"]')) {
            return;
          }
          const input = document.createElement('input');
          input.type = 'hidden';
          input.name = '_token';
          input.value = token;
          form.prepend(input);
        }
        document.querySelectorAll('form').forEach(ensureFormToken);
        const observer = new MutationObserver((records) => {
          records.forEach((record) => {
            record.addedNodes.forEach((node) => {
              if (node.nodeName === 'FORM') {
                ensureFormToken(node);
              } else if (node.querySelectorAll) {
                node.querySelectorAll('form').forEach(ensureFormToken);
              }
            });
          });
        });
        if (document.body) {
          observer.observe(document.body, { childList: true, subtree: true });
        }
        const originalFetch = window.fetch ? window.fetch.bind(window) : null;
        if (originalFetch) {
          window.fetch = function (input, init) {
            init = init || {};
            const headers = new Headers(init.headers || {});
            if (token && !headers.has('X-CSRF-TOKEN')) {
              headers.set('X-CSRF-TOKEN', token);
            }
            init.headers = headers;
            return originalFetch(input, init);
          };
        }
      });
    })();
  </script>
  <header class="site-header">
    <?php
      $env = strtolower($environment ?? 'production');
      if (in_array($env, ['development', 'test'], true)):
        $envColor = $env === 'development' ? '#dc3545' : '#198754';
        $envLabel = strtoupper($env);
    ?>
      <div class="env-ribbon" style="background: <?= $envColor ?>;">
        <?= $envLabel ?>
      </div>
    <?php endif; ?>
    <?php include view_path('partials/navbar.php'); ?>
  </header>
  <?php if (empty($isAdminPage)): ?>
    <?php include view_path('partials/banner.php'); ?>
  <?php endif; ?>

  <?php if (!empty($pageEditor) && (($pageEditor['placement'] ?? 'default') !== 'manual')): ?>
    <?php
      $editor = $pageEditor;
      $mode = $editor['mode'] ?? 'public';
      $buttonHref = null;
      $buttonIcon = $mode === 'admin' ? 'bi-x-octagon-fill' : 'bi-gear-fill';
      $buttonLabel = $editor['label'] ?? ($mode === 'admin' ? 'Exit Editor' : 'Edit Page');
      if ($mode === 'admin') {
          $buttonHref = $editor['returnRoute'] ?? '/';
          $canDisplay = !empty($buttonHref);
      } else {
          $buttonHref = $editor['editRoute'] ?? null;
          $resource = $editor['resource'] ?? $buttonHref;
          $canDisplay = $buttonHref && (!$resource || $auth->canAccess($resource));
      }
    ?>
    <?php if (!empty($canDisplay)): ?>
      <div class="container d-flex justify-content-end page-editor-toggle">
        <a href="<?= htmlspecialchars($buttonHref) ?>" class="btn btn-outline-secondary btn-sm d-flex align-items-center gap-2">
          <i class="bi <?= htmlspecialchars($buttonIcon) ?>"></i>
          <span><?= htmlspecialchars($buttonLabel) ?></span>
        </a>
      </div>
    <?php endif; ?>
  <?php endif; ?>

  <?php
    $updatesHidden = !empty($updatesDismissed);
    $hasSidebarUpdatesData = !empty($sidebarUpdates);
    $updatesPanelVisible = $hasSidebarUpdatesData && !$updatesHidden;
  ?>

  <main id="mainContent" class="container py-4 main-shell <?= $updatesPanelVisible ? 'has-updates-panel' : '' ?>">
    <div class="main-content">
      <?= $content ?>
    </div>
    <?php if ($hasSidebarUpdatesData): ?>
      <div class="updates-floating-panel <?= $updatesPanelVisible ? '' : 'd-none' ?>" data-updates-panel>
        <?php include view_path('partials/sidebar-updates.php'); ?>
      </div>
    <?php endif; ?>
  </main>

  <?php include view_path('partials/footer.php'); ?>
  <?php
    $sessionTimeoutEnabled = (bool)$settings->get('session_timeout_enabled', true);
    if (!empty($currentUser) && $sessionTimeoutEnabled):
      $sessionTimeoutMinutes = (int)$settings->get('session_timeout_minutes', 30);
      if ($sessionTimeoutMinutes < 1) {
          $sessionTimeoutMinutes = 30;
      }
  ?>
    <div class="modal fade" id="sessionTimeoutModal" tabindex="-1" aria-labelledby="sessionTimeoutLabel" aria-hidden="true" data-bs-backdrop="static" data-bs-keyboard="false">
      <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
          <div class="modal-header bg-warning">
            <h5 class="modal-title text-dark text-center w-100" id="sessionTimeoutLabel">Session Expiring Soon</h5>
          </div>
          <div class="modal-body text-center" aria-live="assertive">
            <p class="mb-2">Your session will timeout in</p>
            <div class="display-6 mb-3"><span id="sessionTimeoutCountdown" aria-live="assertive">300</span> seconds</div>
            <div class="alert alert-danger d-none" id="sessionExtendError"></div>
          </div>
          <div class="modal-footer justify-content-center">
            <button type="button" class="btn btn-primary" id="sessionExtendBtn">Extend</button>
            <button type="button" class="btn btn-outline-secondary" id="sessionLogoutNowBtn">Logout Now</button>
          </div>
        </div>
      </div>
    </div>
  <?php endif; ?>
  <script src="/assets/js/jquery.min.js?v=<?= filemtime(base_path('public/assets/js/jquery.min.js')) ?>"></script>
  <script src="/assets/js/bootstrap.bundle.min.js?v=<?= filemtime(base_path('public/assets/js/bootstrap.bundle.min.js')) ?>"></script>
  <?php if (!empty($currentUser) && $sessionTimeoutEnabled): ?>
    <script>
      (function () {
        const timeoutMinutes = <?= (int)$sessionTimeoutMinutes ?>;
        let timeoutMs = Math.max(60000, timeoutMinutes * 60 * 1000);
        const computeWarningLead = (totalMs) => Math.min(totalMs, 300000); // max 5 minutes
        let warningLeadMs = computeWarningLead(timeoutMs);
        let warningDelayMs = Math.max(0, timeoutMs - warningLeadMs);

        const modalEl = document.getElementById('sessionTimeoutModal');
        const countdownEl = document.getElementById('sessionTimeoutCountdown');
        const extendBtn = document.getElementById('sessionExtendBtn');
        const logoutBtn = document.getElementById('sessionLogoutNowBtn');
        const errorEl = document.getElementById('sessionExtendError');
        if (!modalEl || !extendBtn || !logoutBtn || !countdownEl) {
          return;
        }

        const modal = new bootstrap.Modal(modalEl);
        let warningTimer = null;
        let expirationTimer = null;
        let countdownInterval = null;
        let expirationAt = null;

        function clearTimers() {
          if (warningTimer) {
            clearTimeout(warningTimer);
            warningTimer = null;
          }
          if (expirationTimer) {
            clearTimeout(expirationTimer);
            expirationTimer = null;
          }
          if (countdownInterval) {
            clearInterval(countdownInterval);
            countdownInterval = null;
          }
        }

        function formatSeconds(seconds) {
          return Math.max(0, Math.ceil(seconds));
        }

        function updateCountdownDisplay(msRemaining) {
          if (!countdownEl) {
            return;
          }
          countdownEl.textContent = formatSeconds(msRemaining / 1000).toString();
        }

        function showWarning() {
          updateCountdownDisplay(warningLeadMs);
          modal.show();
          if (countdownInterval) {
            clearInterval(countdownInterval);
          }

          let remaining = warningLeadMs;
          countdownInterval = setInterval(() => {
            remaining -= 1000;
            updateCountdownDisplay(Math.max(remaining, 0));
            if (remaining <= 0) {
              clearInterval(countdownInterval);
            }
          }, 1000);
        }

        function expireSession() {
          modal.hide();
          window.location.href = '/logout?reason=session_expired';
        }

        function resetTimers() {
          clearTimers();
          expirationAt = Date.now() + timeoutMs;
          warningTimer = setTimeout(showWarning, warningDelayMs);
          expirationTimer = setTimeout(expireSession, timeoutMs);
        }

        function disableTimeoutTracking() {
          clearTimers();
          modal.hide();
        }

        function extendSession() {
          if (errorEl) {
            errorEl.classList.add('d-none');
            errorEl.textContent = '';
          }
          extendBtn.disabled = true;
          const token = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || (window.csrfToken || '');
          const formData = new FormData();
          if (token) {
            formData.append('_token', token);
          }
          fetch('/session/extend', {
            method: 'POST',
            credentials: 'same-origin',
            headers: token ? { 'X-CSRF-TOKEN': token, 'X-Requested-With': 'XMLHttpRequest' } : { 'X-Requested-With': 'XMLHttpRequest' },
            body: formData,
          })
            .then((response) => {
              if (!response.ok) {
                return response.json().catch(() => ({})).then((data) => {
                  const err = new Error('Failed to extend session');
                  err.status = response.status;
                  err.data = data;
                  throw err;
                });
              }
              return response.json().catch(() => ({}));
            })
            .then((data) => {
              extendBtn.disabled = false;
              if (data && data.timeout_enabled === false) {
                disableTimeoutTracking();
                return;
              }
              if (data && typeof data.timeout_seconds === 'number') {
                timeoutMs = Math.max(60000, data.timeout_seconds * 1000);
                warningLeadMs = computeWarningLead(timeoutMs);
                warningDelayMs = Math.max(0, timeoutMs - warningLeadMs);
              }
              modal.hide();
              resetTimers();
            })
            .catch((err) => {
              extendBtn.disabled = false;
              if (errorEl) {
                const status = err?.status;
                const msgFromServer = err?.data?.error;
                if (status === 401) {
                  errorEl.textContent = 'Session expired. Please log in again.';
                } else if (status === 419) {
                  errorEl.textContent = msgFromServer || 'Security token expired. Please refresh the page and log in again.';
                } else {
                  errorEl.textContent = msgFromServer || 'Unable to extend your session. Please try again or save your work.';
                }
                errorEl.classList.remove('d-none');
              }
            });
        }

        logoutBtn.addEventListener('click', function () {
          window.location.href = '/logout';
        });

        extendBtn.addEventListener('click', extendSession);

        resetTimers();
      })();
    </script>
  <?php endif; ?>
  <div class="toast-container position-fixed top-0 end-0 p-3" style="z-index: 2000;">
    <div id="appToast" class="toast text-white bg-dark border-0" role="status" aria-live="polite" aria-atomic="true">
      <div class="toast-header">
        <strong class="me-auto" data-toast-title>Notification</strong>
        <button type="button" class="btn-close" data-bs-dismiss="toast" aria-label="Close"></button>
      </div>
      <div class="toast-body" data-toast-body></div>
    </div>
  </div>
  <script>
    (function () {
      const toastEl = document.getElementById('appToast');
      if (!toastEl) {
        window.showToast = function () {};
        window.refreshPastorPending = function () {};
        return;
      }
      const toastTitle = toastEl.querySelector('[data-toast-title]');
      const toastBody = toastEl.querySelector('[data-toast-body]');
      const bsToast = new bootstrap.Toast(toastEl, { delay: 4000 });

      window.showToast = function (message, type = 'success') {
        toastEl.classList.remove('bg-success', 'bg-danger', 'bg-dark');
        if (type === 'success') {
          toastEl.classList.add('bg-success');
        } else if (type === 'error') {
          toastEl.classList.add('bg-danger');
        } else {
          toastEl.classList.add('bg-dark');
        }
        if (toastTitle) {
          toastTitle.textContent = type === 'error' ? 'Error' : 'Notice';
        }
        if (toastBody) {
          toastBody.textContent = message;
        }
        bsToast.show();
      };

      const alertIcon = document.querySelector('[data-pastor-alert]');
      const alertCount = alertIcon?.querySelector('[data-pastor-alert-count]');

      window.updatePastorAlert = function (count) {
        if (!alertIcon || !alertCount) return;
        const value = parseInt(count, 10) || 0;
        alertIcon.dataset.count = value;
        alertCount.textContent = value;
        alertIcon.classList.toggle('d-none', value <= 0);
        alertIcon.setAttribute('aria-label', value > 0 ? `You have ${value} pending appointment requests` : 'No pending appointment requests');
      };

      window.refreshPastorPending = function () {
        fetch('/pastor/appointments/count', {
          headers: { 'X-Requested-With': 'XMLHttpRequest' }
        })
          .then((resp) => resp.ok ? resp.json() : Promise.reject())
          .then((data) => {
            if (typeof data.count !== 'undefined') {
              window.updatePastorAlert(data.count);
            }
          })
          .catch(() => {});
      };
    })();
  </script>
  <?php if ($hasSidebarUpdatesData): ?>
    <script>
      (function () {
        const panel = document.querySelector('[data-updates-panel]');
        if (!panel) {
          document.querySelectorAll('[data-show-updates]').forEach((btn) => btn.remove());
          return;
        }

        const closeBtn = panel.querySelector('[data-close-updates]');
        const shell = document.querySelector('.main-shell');
        const launcherButtons = document.querySelectorAll('[data-show-updates]');
        const countBadges = document.querySelectorAll('[data-updates-count]');

        const showLaunchers = () => {
          launcherButtons.forEach((btn) => btn.classList.remove('d-none'));
        };

        const hideLaunchers = () => {
          launcherButtons.forEach((btn) => btn.classList.add('d-none'));
        };

        function showPanel() {
          panel.classList.remove('d-none');
          if (shell) {
            shell.classList.add('has-updates-panel');
          }
        }

        function hidePanel() {
          panel.classList.add('d-none');
          if (shell) {
            shell.classList.remove('has-updates-panel');
          }
        }

        if (closeBtn) {
          closeBtn.addEventListener('click', function () {
            hidePanel();
            showLaunchers();
            fetch('/session/sidebar-updates', {
              method: 'POST',
              headers: {
                'Content-Type': 'application/x-www-form-urlencoded',
                'X-Requested-With': 'XMLHttpRequest'
              },
              body: 'hidden=1'
            }).catch(() => {});
          });
        }

        launcherButtons.forEach((btn) => {
          btn.addEventListener('click', function () {
            fetch('/session/sidebar-updates', {
              method: 'POST',
              headers: {
                'Content-Type': 'application/x-www-form-urlencoded',
                'X-Requested-With': 'XMLHttpRequest'
              },
              body: 'hidden=0'
            }).catch(() => {}).finally(() => {
              showPanel();
              hideLaunchers();
            });
          });
        });

        function updateCountBadge(value) {
          countBadges.forEach((badge) => {
            badge.textContent = value;
          });
        }

        function refreshCount() {
          if (!countBadges.length) {
            return;
          }
          fetch('/session/sidebar-updates/count', {
            headers: { 'X-Requested-With': 'XMLHttpRequest' }
          })
            .then((response) => {
              if (!response.ok) {
                throw new Error('Failed to fetch count');
              }
              return response.json();
            })
            .then((data) => {
              if (typeof data.count === 'number') {
                updateCountBadge(data.count);
              }
            })
            .catch(() => {});
        }

        if (countBadges.length) {
          const initial = countBadges[0].dataset.initialCount;
          if (typeof initial !== 'undefined') {
            updateCountBadge(initial);
          }
          refreshCount();
          setInterval(refreshCount, 600000);
        }

        if (panel.classList.contains('d-none')) {
          showLaunchers();
        }
      })();
    </script>
  <?php endif; ?>
  <?php if (!empty($isAdminPage)): ?>
    <script>
      // WCAG 2.1 AA contrast helpers (client-side) applied to admin main content.
      (function () {
        const body = document.body;
        if (!body || !body.classList.contains('admin-layout')) return;

        const parseColor = (value) => {
          const v = (value || '').trim();
          const hex = v.match(/^#?([0-9a-f]{6})$/i);
          if (hex) {
            const h = hex[1];
            return [parseInt(h.slice(0, 2), 16), parseInt(h.slice(2, 4), 16), parseInt(h.slice(4, 6), 16), 1];
          }
          const rgb = v.match(/rgba?\s*\(\s*([0-9.]+)\s*,\s*([0-9.]+)\s*,\s*([0-9.]+)(?:\s*,\s*([0-9.]+))?\s*\)/i);
          if (rgb) {
            return [parseFloat(rgb[1]), parseFloat(rgb[2]), parseFloat(rgb[3]), rgb[4] !== undefined ? parseFloat(rgb[4]) : 1];
          }
          return null;
        };

        const relativeLuminance = (r, g, b) => {
          const srgb = [r / 255, g / 255, b / 255];
          const linear = srgb.map(c => c <= 0.03928 ? c / 12.92 : Math.pow((c + 0.055) / 1.055, 2.4));
          return 0.2126 * linear[0] + 0.7152 * linear[1] + 0.0722 * linear[2];
        };

        const contrastRatio = (l1, l2) => {
          const lighter = Math.max(l1, l2);
          const darker = Math.min(l1, l2);
          return (lighter + 0.05) / (darker + 0.05);
        };

        const composite = (fg, bg) => {
          const [fr, fgC, fb, fa] = fg;
          const [br, bgC, bb] = bg;
          return [
            fr * fa + br * (1 - fa),
            fgC * fa + bgC * (1 - fa),
            fb * fa + bb * (1 - fa)
          ];
        };

        const getContrastingTextColor = (backgroundColor, pageBaseBackgroundColor = '#ffffff') => {
          const bg = parseColor(backgroundColor) || parseColor(pageBaseBackgroundColor) || [255, 255, 255, 1];
          let [r, g, b, a] = bg;
          if (a < 1) {
            const base = parseColor(pageBaseBackgroundColor) || [255, 255, 255, 1];
            [r, g, b] = composite([r, g, b, a], base);
          }
          const lBg = relativeLuminance(r, g, b);
          const contrastWithBlack = contrastRatio(lBg, 0);
          const contrastWithWhite = contrastRatio(lBg, 1);
          if (contrastWithBlack >= 4.5 && contrastWithWhite >= 4.5) {
            return contrastWithBlack >= contrastWithWhite ? '#000000' : '#FFFFFF';
          }
          if (contrastWithBlack >= 4.5) return '#000000';
          if (contrastWithWhite >= 4.5) return '#FFFFFF';
          const palette = ['#111111', '#222222', '#333333', '#444444', '#555555', '#666666', '#777777', '#888888', '#999999', '#AAAAAA', '#BBBBBB', '#CCCCCC', '#DDDDDD', '#EEEEEE'];
          let best = '#000000';
          let bestContrast = 0;
          for (const candidate of palette) {
            const c = parseColor(candidate);
            if (!c) continue;
            const lc = relativeLuminance(c[0], c[1], c[2]);
            const ratio = contrastRatio(lBg, lc);
            if (ratio > bestContrast) {
              bestContrast = ratio;
              best = candidate;
            }
            if (ratio >= 4.5) break;
          }
          return best;
        };

        const getEffectiveBackgroundColor = (el) => {
          let node = el;
          while (node) {
            const bg = window.getComputedStyle(node).backgroundColor;
            if (bg && bg !== 'transparent' && bg !== 'rgba(0, 0, 0, 0)') {
              return bg;
            }
            node = node.parentElement;
          }
          return window.getComputedStyle(document.body).backgroundColor || '#ffffff';
        };

        const applyContrast = () => {
          const scope = document.querySelector('.main-content');
          if (!scope) return;
          const baseBg = window.getComputedStyle(document.body).backgroundColor || '#ffffff';
          const exclude = ['BUTTON', 'INPUT', 'SELECT', 'OPTION', 'TEXTAREA'];
          scope.querySelectorAll('*').forEach((el) => {
            if (exclude.includes(el.tagName)) return;
            if (el.closest('.navbar') || el.closest('header') || el.closest('footer')) return;
            const bg = getEffectiveBackgroundColor(el);
            const textColor = getContrastingTextColor(bg, baseBg);
            el.style.setProperty('color', textColor, 'important');
          });
        };

        window.addEventListener('load', () => requestAnimationFrame(applyContrast));
      })();
    </script>
  <?php endif; ?>
</body>
</html>
