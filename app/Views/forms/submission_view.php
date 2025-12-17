<?php
/**
 * This file is part of the Liberty Baptist application.
 *
 * This code was generated with the help and grace of God.
 *
 * @package  App\\Views
 * @brief    View for submission_view.
 */
$submission = $submission ?? [];
$values = $values ?? [];
$formId = $submission['form_id'] ?? null;
?>
<div class="container py-5">
  <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center mb-4 gap-3">
    <div>
      <h2 class="fw-bold mb-1">Submission #<?= htmlspecialchars($submission['id'] ?? '') ?></h2>
      <p class="text-muted mb-0">Details captured from the form.</p>
    </div>
    <?php if ($formId): ?>
      <a class="btn btn-outline-secondary btn-sm" href="/admin/forms/<?= (int)$formId ?>/submissions">
        <i class="bi bi-arrow-left"></i> Back to submissions
      </a>
    <?php endif; ?>
  </div>

  <div class="card shadow-sm mb-4">
    <div class="card-body">
      <div class="row g-3">
        <div class="col-md-4">
          <div class="text-muted small">Submitted at</div>
          <div class="fw-semibold"><?= htmlspecialchars($submission['submitted_at'] ?? '') ?></div>
        </div>
        <div class="col-md-4">
          <div class="text-muted small">Submitted by</div>
          <div class="fw-semibold">
            <?= htmlspecialchars($submission['submitted_by_display'] ?? ($submission['submitted_by'] ? 'User #' . $submission['submitted_by'] : 'Unauthenticated')) ?>
          </div>
        </div>
        <div class="col-md-4">
          <div class="text-muted small">IP Address</div>
          <div class="fw-semibold"><?= htmlspecialchars($submission['ip_address'] ?? '') ?></div>
        </div>
        <div class="col-12">
          <div class="text-muted small">User Agent</div>
          <div class="fw-semibold text-break"><?= htmlspecialchars($submission['user_agent'] ?? '') ?></div>
        </div>
      </div>
    </div>
  </div>

  <div class="card shadow-sm">
    <div class="card-body">
      <h5 class="mb-3">Submitted Values</h5>
      <?php if (empty($values)): ?>
        <p class="text-muted mb-0">No values were recorded.</p>
      <?php else: ?>
        <div class="table-responsive">
          <table class="table align-middle">
            <thead class="table-light">
              <tr>
                <th>Field</th>
                <th>Value</th>
              </tr>
            </thead>
            <tbody>
          <?php foreach ($values as $value): ?>
            <?php
              $decoded = json_decode($value['value'] ?? '', true);
              $displayValue = is_array($decoded) ? implode(', ', $decoded) : ($value['value'] ?? '');
              $label = $value['label'] ?? ($value['field_name'] ?? '');
            ?>
            <tr>
              <td class="fw-semibold"><?= htmlspecialchars($label) ?></td>
              <td><?= nl2br(htmlspecialchars($displayValue)) ?></td>
            </tr>
          <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      <?php endif; ?>
    </div>
  </div>
</div>

