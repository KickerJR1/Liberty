<?php
/**
 * This file is part of the Liberty Baptist application.
 *
 * This code was generated with the help and grace of God.
 *
 * @package  App\\Views
 * @brief    View for index.
 */
$sections = $sections ?? [];
  $grouped = [
    'address' => [],
    'history' => [],
    'contact' => [],
    'additional' => [],
    'general' => [],
  ];
  foreach ($sections as $section) {
    $type = strtolower($section['section_type'] ?? 'general');
    if (!isset($grouped[$type])) {
      $grouped['general'][] = $section;
    } else {
      $grouped[$type][] = $section;
    }
  }
?>

<div class="row align-items-center mb-4">
  <div class="col">
    <h1 class="display-5 fw-semibold mb-2">About Liberty Baptist Church</h1>
    <p class="text-muted mb-0">Serving Strasburg, Virginia and the Shenandoah Valley.</p>
  </div>
</div>

<?php if (empty($sections)): ?>
  <div class="alert alert-info">About information is being prepared. Please check back soon.</div>
<?php else: ?>
  <div class="row g-4">
    <?php foreach (['history','address','contact','additional','general'] as $category): ?>
      <?php foreach ($grouped[$category] as $section): ?>
        <div class="col-12">
          <div class="card shadow-sm border-0 h-100">
            <div class="card-body">
              <h4 class="fw-semibold mb-3"><?= htmlspecialchars($section['title']) ?></h4>
              <div class="text-body">
                <?= nl2br(htmlspecialchars($section['content'])) ?>
              </div>
            </div>
          </div>
        </div>
      <?php endforeach; ?>
    <?php endforeach; ?>
  </div>
<?php endif; ?>

