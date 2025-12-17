<?php
?>
<div class="container py-5">
  <h2 class="mb-4">Share Updates</h2>

  <?php if (!empty($errors)): ?>
    <div class="alert alert-danger">
      <ul class="mb-0">
        <?php foreach ($errors as $error): ?>
          <li><?= htmlspecialchars($error) ?></li>
        <?php endforeach; ?>
      </ul>
    </div>
  <?php elseif (!empty($success)): ?>
    <div class="alert alert-success"><?= htmlspecialchars($success) ?></div>
  <?php endif; ?>

  <div class="row g-4">
    <div class="col-lg-6">
      <div class="card shadow-sm h-100">
        <div class="card-body">
          <h5 class="card-title">New Update</h5>
          <p class="text-muted">Send an update to all approved users and publish it to the Updates page.</p>

          <form method="POST">
            <div class="mb-3">
              <label class="form-label" for="updateTitle">Title</label>
              <input type="text" id="updateTitle" name="title" class="form-control" value="<?= htmlspecialchars($input['title'] ?? '') ?>" required>
            </div>
            <div class="mb-3">
              <label class="form-label" for="updateMessage">Message</label>
              <textarea id="updateMessage" name="message" class="form-control" rows="8" required><?= htmlspecialchars($input['message'] ?? '') ?></textarea>
              <div class="form-text">This content will be emailed and posted exactly as written. HTML is not necessary.</div>
            </div>
            <div class="form-check form-switch mb-3">
              <input
                class="form-check-input"
                type="checkbox"
                role="switch"
                id="sendEmail"
                name="send_email"
                value="1"
                <?= empty($input['send_email']) ? '' : 'checked' ?>
              >
              <label class="form-check-label" for="sendEmail">Email this update to all approved users</label>
            </div>
            <button class="btn btn-primary">Post Update</button>
          </form>
        </div>
      </div>
    </div>

    <div class="col-lg-6">
      <div class="card shadow-sm h-100">
        <div class="card-body">
          <h5 class="card-title">Recent Updates</h5>
          <?php if (empty($recentUpdates)): ?>
            <p class="text-muted mb-0">No updates have been posted yet.</p>
          <?php else: ?>
            <div class="list-group list-group-flush">
              <?php foreach ($recentUpdates as $update): ?>
                <div class="list-group-item px-0">
                  <h6 class="mb-1"><?= htmlspecialchars($update['title']) ?></h6>
                  <div class="small text-muted">
                    Posted <?= date('M j, Y g:i A', strtotime($update['created_at'])) ?>
                    <?php if (!empty($update['author_name'])): ?>
                      by <?= htmlspecialchars($update['author_name']) ?>
                    <?php endif; ?>
                    <?php if (!empty($update['send_email'])): ?>
                      <span class="badge bg-primary ms-2">Email Sent</span>
                    <?php endif; ?>
                  </div>
                  <p class="mb-0 mt-2 text-muted" style="white-space: pre-line;"><?= htmlspecialchars(mb_strimwidth($update['body'], 0, 160, '...')) ?></p>
                </div>
              <?php endforeach; ?>
            </div>
          <?php endif; ?>
        </div>
      </div>
    </div>
  </div>
</div>


