<?php
?>
<div class="row align-items-center mb-4">
  <div class="col">
    <h1 class="display-5 fw-semibold mb-1">What We Believe</h1>
    <p class="text-muted mb-0">Liberty Baptist Church of Strasburg, Virginia</p>
  </div>
</div>

<?php if (empty($beliefs)): ?>
  <div class="alert alert-info">
    Belief statements are being prepared. Please check back soon.
  </div>
<?php else: ?>
  <div class="row g-3">
    <?php foreach ($beliefs as $belief): ?>
      <div class="col-12">
        <div class="card shadow-sm border-0">
          <div class="card-body">
            <?php $title = trim((string)($belief['title'] ?? '')); ?>
            <?php if ($title !== ''): ?>
              <h4 class="fw-semibold mb-3"><?= htmlspecialchars($title) ?></h4>
            <?php endif; ?>
            <div class="text-body"><?= $belief['content'] ?? '' ?></div>
          </div>
        </div>
      </div>
    <?php endforeach; ?>
  </div>
<?php endif; ?>


