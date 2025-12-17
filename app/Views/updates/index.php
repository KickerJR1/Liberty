<?php
?>
<div class="container py-5">
  <h2 class="mb-4">Updates</h2>
  <p class="text-muted">Messages from the pastoral staff. The newest updates appear first.</p>

  <?php if (empty($updates)): ?>
    <div class="alert alert-info mb-0">
      No updates have been posted yet. Please check back soon.
    </div>
  <?php else: ?>
    <div class="list-group">
      <?php foreach ($updates as $update): ?>
        <div class="list-group-item">
          <h4 class="h5 mb-1"><?= htmlspecialchars($update['title']) ?></h4>
          <div class="small text-muted mb-3">
            <?= date('F j, Y g:i A', strtotime($update['created_at'])) ?>
            <?php if (!empty($update['author_name'])): ?>
              &middot; <?= htmlspecialchars($update['author_name']) ?>
            <?php endif; ?>
          </div>
          <p class="mb-0" style="white-space: pre-line;"><?= nl2br(htmlspecialchars($update['body'])) ?></p>
        </div>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>
</div>


