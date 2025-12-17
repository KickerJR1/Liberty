<?php
/**
 * This file is part of the Liberty Baptist application.
 *
 * This code was generated with the help and grace of God.
 *
 * @package  App\\Views
 * @brief    View for list.
 */
$forms = $forms ?? [];
$canManageForms = $canManageForms ?? false;
?>
<div class="container py-5">
  <div class="row justify-content-center">
    <div class="col-lg-8">
      <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
          <h1 class="h4 fw-bold mb-1">Forms</h1>
          <p class="text-muted mb-0">Fill out any available form below.</p>
        </div>
        <?php if ($canManageForms): ?>
          <a href="/admin/forms" class="btn btn-outline-secondary">
            <i class="bi bi-gear"></i> Manage Forms
          </a>
        <?php endif; ?>
      </div>

      <?php if (empty($forms)): ?>
        <div class="alert alert-info">No forms are currently available.</div>
      <?php else: ?>
        <div class="list-group">
          <?php foreach ($forms as $form): ?>
            <a href="/forms/<?= htmlspecialchars($form['slug']) ?>" class="list-group-item list-group-item-action d-flex justify-content-between align-items-center">
              <div>
                <div class="fw-semibold"><?= htmlspecialchars($form['name']) ?></div>
                <?php if (!empty($form['description'])): ?>
                  <div class="text-muted small"><?= htmlspecialchars($form['description']) ?></div>
                <?php endif; ?>
              </div>
              <span class="badge bg-success">Open</span>
            </a>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>
    </div>
  </div>
</div>

