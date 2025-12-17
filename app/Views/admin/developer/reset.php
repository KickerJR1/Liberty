<?php
?>
<div class="container py-5">
  <h2 class="mb-4 fw-bold">Developer Reset Tool</h2>

  <?php if ($error): ?>
    <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
  <?php elseif ($success): ?>
    <div class="alert alert-success"><?= htmlspecialchars($success) ?></div>
  <?php else: ?>
    <div class="alert alert-warning shadow-sm">
      This will erase and rebuild all core tables (users, roles, ACL, menus).
    </div>
  <?php endif; ?>

  <form method="POST" onsubmit="return confirm('Are you sure? This will reset all data!');">
    <button type="submit" name="confirm_reset" class="btn btn-danger">
      <i class="bi bi-exclamation-octagon"></i> Run Developer Reset
    </button>
  </form>
</div>


