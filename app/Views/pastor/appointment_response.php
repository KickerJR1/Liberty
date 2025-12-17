<?php
/**
 * This file is part of the Liberty Baptist application.
 *
 * This code was generated with the help and grace of God.
 *
 * @package  App\\Views
 * @brief    View for appointment_response.
 */
$appointmentData = is_array($appointment) ? $appointment : [];
$hasAppointment = !empty($appointmentData);
$requestedLabel = $formatted['requested'] ?? ($appointmentData['requested_time'] ?? '');
$suggestedLabel = $formatted['suggested'] ?? ($appointmentData['suggested_time'] ?? '');
?>
<div class="row justify-content-center">
  <div class="col-lg-7">
    <div class="card shadow-sm">
      <div class="card-body">
        <h3 class="card-title mb-3">Respond to Proposed Appointment</h3>
        <p class="text-muted">Confirm or decline the time suggested by the pastor so we can finalize your meeting.</p>

        <?php if (!empty($error)): ?>
          <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>
        <?php if (!empty($message)): ?>
          <div class="alert alert-success"><?= htmlspecialchars($message) ?></div>
        <?php endif; ?>

        <?php if ($hasAppointment): ?>
          <dl class="row mb-4">
            <dt class="col-sm-4">Topic</dt>
            <dd class="col-sm-8"><?= htmlspecialchars($appointmentData['topic'] ?? '') ?></dd>
            <dt class="col-sm-4">Original Request</dt>
            <dd class="col-sm-8"><?= htmlspecialchars($requestedLabel ?: 'Not available') ?></dd>
            <dt class="col-sm-4">Proposed Time</dt>
            <dd class="col-sm-8">
              <?php if ($suggestedLabel): ?>
                <?= htmlspecialchars($suggestedLabel) ?>
              <?php else: ?>
                <span class="text-muted">No alternate time provided.</span>
              <?php endif; ?>
            </dd>
          </dl>
        <?php endif; ?>

        <?php if ($canRespond && $hasAppointment): ?>
          <form method="POST" class="d-flex flex-column gap-3">
            <input type="hidden" name="_token" value="<?= htmlspecialchars($csrfToken) ?>">
            <input type="hidden" name="token" value="<?= htmlspecialchars($token) ?>">
            <input type="hidden" name="id" value="<?= (int)($appointmentData['id'] ?? 0) ?>">
            <div class="d-flex flex-wrap gap-2">
              <button class="btn btn-success" name="decision" value="accept" type="submit">
                <i class="bi bi-check-circle"></i> Accept Proposed Time
              </button>
              <button class="btn btn-outline-danger" name="decision" value="decline" type="submit">
                <i class="bi bi-x-circle"></i> Decline
              </button>
            </div>
          </form>
        <?php else: ?>
          <p class="text-muted mb-0">
            Need to request another appointment?
            <a href="/pastor/appointment">Return to the appointment request page.</a>
          </p>
        <?php endif; ?>

        <div class="mt-4">
          <a href="/" class="btn btn-link px-0 text-decoration-none">
            <i class="bi bi-arrow-left"></i> Back to Home
          </a>
        </div>
      </div>
    </div>
  </div>
</div>

