<?php
?>
<div class="container py-5">
  <h2 class="mb-4">Two-Factor Authentication</h2>

  <?php if (!empty($error)): ?>
    <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
  <?php elseif (!empty($success)): ?>
    <div class="alert alert-success"><?= htmlspecialchars($success) ?></div>
  <?php endif; ?>

  <?php if (!empty($user['two_factor_enabled']) && !empty($user['two_factor_secret'])): ?>
    <div class="card shadow-sm mb-4">
      <div class="card-body">
        <h5 class="card-title">Status</h5>
        <p class="mb-3">Two-factor authentication is currently <strong>enabled</strong> for your account.</p>
        <?php if ($isRequired): ?>
          <p class="text-muted mb-0">This feature is required for your account and cannot be disabled.</p>
        <?php else: ?>
          <form method="POST" class="d-inline">
            <input type="hidden" name="action" value="disable">
            <button type="submit" class="btn btn-outline-danger">Disable Two-Factor</button>
          </form>
        <?php endif; ?>
      </div>
    </div>
  <?php else: ?>
    <div class="row g-4">
      <div class="col-lg-6">
        <div class="card shadow-sm h-100">
          <div class="card-body">
            <h5 class="card-title">Step 1: Install Authenticator</h5>
            <p>Install Microsoft or Google Authenticator on your mobile device.</p>
            <ul>
              <li>Microsoft Authenticator: iOS / Android stores</li>
              <li>Google Authenticator: iOS / Android stores</li>
            </ul>
            <h5 class="card-title mt-4">Step 2: Scan the QR Code</h5>
            <?php if ($qrUrl): ?>
              <img src="<?= htmlspecialchars($qrUrl) ?>" alt="QR Code" class="img-fluid border rounded">
            <?php else: ?>
              <p class="text-muted">Generating QR code...</p>
            <?php endif; ?>
            <?php if ($pendingSecret): ?>
              <p class="mt-3 mb-0 small text-muted">Manual code: <code><?= htmlspecialchars($pendingSecret) ?></code></p>
            <?php endif; ?>
          </div>
        </div>
      </div>
      <div class="col-lg-6">
        <div class="card shadow-sm h-100">
          <div class="card-body">
            <h5 class="card-title">Step 3: Verify and Enable</h5>
            <p>Enter the 6-digit code from your authenticator app to finish.</p>
            <form method="POST">
              <input type="hidden" name="action" value="enable">
              <div class="mb-3">
                <label class="form-label">Authentication Code</label>
                <input type="text" name="code" class="form-control" pattern="[0-9]*" inputmode="numeric" required>
              </div>
              <button class="btn btn-primary">Enable Two-Factor</button>
            </form>
            <p class="text-muted mt-3 mb-0 small">
              Codes refresh every 30 seconds. Ensure device time is accurate.
            </p>
          </div>
        </div>
      </div>
    </div>
  <?php endif; ?>
</div>


