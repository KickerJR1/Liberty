<?php
/**
 * This file is part of the Liberty Baptist application.
 *
 * This code was generated with the help and grace of God.
 *
 * @package  App\\Views
 * @brief    View for banner.
 */
if (!empty($banner)): ?>
  <div class="banner">
    <img src="<?= htmlspecialchars($banner['image_path'] ?? '/assets/images/default_banner.jpg') ?>"
         alt="<?= htmlspecialchars($banner['title'] ?? '') ?>">

    <div class="overlay"></div>

    <div class="text-content">
      <?php if (!empty($banner['title'])): ?>
        <h1 class="fw-bold display-5 mb-2"><?= htmlspecialchars($banner['title']) ?></h1>
      <?php endif; ?>

      <?php if (!empty($banner['subtitle'])): ?>
        <p class="lead mb-0"><?= htmlspecialchars($banner['subtitle']) ?></p>
      <?php endif; ?>

      <?php if (!empty($banner['link_url'])): ?>
        <a href="<?= htmlspecialchars($banner['link_url']); ?>"
           class="btn btn-primary btn-lg mt-3 shadow">
           Learn More <i class="bi bi-arrow-right-circle"></i>
        </a>
      <?php endif; ?>
    </div>
  </div>
<?php endif; ?>

