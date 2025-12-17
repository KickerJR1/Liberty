<?php
?>
<div class="container py-5">
  <h2 class="mb-4">Password Policy</h2>

  <?php if (!empty($error)): ?>
    <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
  <?php elseif (!empty($success)): ?>
    <div class="alert alert-success"><?= htmlspecialchars($success) ?></div>
  <?php endif; ?>

  <div class="card shadow-sm">
    <div class="card-body">
      <form method="POST">
        <div class="row g-3">
          <div class="col-md-3">
            <label class="form-label">Uppercase Letters</label>
            <input type="number" min="0" name="policy[uppercase]" class="form-control" value="<?= (int)$policy['uppercase'] ?>">
          </div>
          <div class="col-md-3">
            <label class="form-label">Lowercase Letters</label>
            <input type="number" min="0" name="policy[lowercase]" class="form-control" value="<?= (int)$policy['lowercase'] ?>">
          </div>
          <div class="col-md-2">
            <label class="form-label">Digits</label>
            <input type="number" min="0" name="policy[digits]" class="form-control" value="<?= (int)$policy['digits'] ?>">
          </div>
          <div class="col-md-2">
            <label class="form-label">Special Characters</label>
            <input type="number" min="0" name="policy[special]" class="form-control" value="<?= (int)$policy['special'] ?>">
          </div>
          <div class="col-md-2">
            <label class="form-label">Minimum Length</label>
            <input type="number" min="1" name="policy[min_length]" class="form-control" value="<?= (int)$policy['min_length'] ?>">
          </div>
        </div>
        <p class="text-muted small mt-3">These requirements apply to new passwords going forward.</p>
        <button class="btn btn-primary mt-2">Save Policy</button>
      </form>
    </div>
  </div>
</div>


