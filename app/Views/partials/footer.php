<?php
/**
 * This file is part of the Liberty Baptist application.
 *
 * This code was generated with the help and grace of God.
 *
 * @package  App\\Views
 * @brief    View for footer.
 */
$sanitizeColor = function (?string $value, string $default): string {
    if (is_string($value) && preg_match('/^#[0-9A-Fa-f]{6}$/', $value)) {
        return strtoupper($value);
    }
    return $default;
};
$navbarBgStart = $sanitizeColor($settings->get('navbar_background_start', '#0D6EFD'), '#0D6EFD');
$navbarBgEnd = $sanitizeColor($settings->get('navbar_background_end', '#6610F2'), '#6610F2');
$navbarUseGradient = (bool)$settings->get('navbar_use_gradient', true);
$navbarFontColor = $sanitizeColor($settings->get('navbar_font_color', '#FFFFFF'), '#FFFFFF');
$navbarFontFamily = (string)$settings->get('navbar_font_family', 'inherit');
$facebookUrl = trim((string)$settings->get('footer_facebook_url', ''));
$footerText = (string)$settings->get('footer_text', 'This is the footer');
$footerStyleParts = [];
$footerStyleParts[] = $navbarUseGradient
    ? "background-image: linear-gradient(90deg, {$navbarBgStart}, {$navbarBgEnd});"
    : "background-color: {$navbarBgStart};";
$footerStyleParts[] = "color: {$navbarFontColor};";
if ($navbarFontFamily !== 'inherit') {
    $footerStyleParts[] = "font-family: {$navbarFontFamily};";
}
$footerInlineStyle = implode(' ', $footerStyleParts);
?>
<style>
  footer.footer-custom a {
    color: <?= $navbarFontColor ?>;
  }
  footer.footer-custom a:hover {
    opacity: 0.85;
  }
  footer.footer-custom .footer-muted {
    color: <?= $navbarFontColor ?>;
    opacity: 0.85;
  }
  footer.footer-custom .footer-social {
    display: inline-flex;
    align-items: center;
    gap: 0.5rem;
    font-size: 1.5rem;
  }
</style>
<footer class="mt-5 border-top footer-custom" style="<?= htmlspecialchars($footerInlineStyle) ?>">
  <div class="container py-4 d-flex align-items-center justify-content-between flex-wrap gap-3">
    <div class="footer-social">
      <?php if ($facebookUrl !== ''): ?>
        <a href="<?= htmlspecialchars($facebookUrl) ?>" target="_blank" rel="noopener" aria-label="Facebook">
          <i class="bi bi-facebook"></i>
        </a>
      <?php else: ?>
        <i class="bi bi-facebook" aria-hidden="true"></i>
      <?php endif; ?>
    </div>
    <div class="flex-grow-1 text-center" style="flex:1 1 0; min-width:0;">
      <div class="fw-semibold text-nowrap" style="white-space: nowrap; overflow: hidden; text-overflow: ellipsis; padding: 2px 50px;">
        <?= $footerText ?>
      </div>
    </div>
    <div class="ms-auto text-end">
      <p class="footer-muted mb-0">&copy; <?= date('Y') ?> <?= htmlspecialchars($appName ?? 'My PHP Site') ?>. All rights reserved.</p>
    </div>
  </div>
</footer>
<?php include view_path('partials/prayer-modal.php'); ?>
