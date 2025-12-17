<?php
?>
<div class="d-flex justify-content-between align-items-center mb-4">
  <div>
    <h3 class="mb-0">Calendar Events</h3>
    <p class="text-muted mb-0">Manage upcoming events. Drag-and-drop edits are also available on the public calendar.</p>
  </div>
  <div class="d-flex gap-2">
    <a href="/calendar" class="btn btn-secondary">Return</a>
    <a href="/admin/calendar/events/create" class="btn btn-primary">
      <i class="bi bi-plus-lg"></i> Create Event
    </a>
  </div>
</div>

<div class="card shadow-sm">
  <div class="card-body">
    <?php if (!empty($success)): ?>
      <div class="alert alert-success"><?= htmlspecialchars($success) ?></div>
    <?php endif; ?>
    <?php if (!empty($error)): ?>
      <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>
    <div class="table-responsive">
      <table class="table align-middle">
        <thead>
          <tr>
            <th>Title</th>
            <th>Category</th>
            <th>Start</th>
            <th>End</th>
            <th>Visibility</th>
            <th class="text-end">Actions</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($events as $event): ?>
            <tr>
              <td><?= htmlspecialchars($event['title']) ?></td>
              <td><?= htmlspecialchars($event['category_name']) ?></td>
              <td><?= htmlspecialchars(date('M d, Y g:i A', strtotime($event['start_at']))) ?></td>
              <td><?= htmlspecialchars(date('M d, Y g:i A', strtotime($event['end_at']))) ?></td>
              <td>
                <span class="badge <?= $event['visibility'] === 'public' ? 'bg-success' : 'bg-secondary' ?>">
                  <?= ucfirst($event['visibility']) ?>
                </span>
              </td>
              <td class="text-end">
                <a href="/admin/calendar/events/<?= (int)$event['id'] ?>/edit" class="btn btn-sm btn-outline-primary">Edit</a>
                <form method="POST" class="d-inline" action="/admin/calendar/events/<?= (int)$event['id'] ?>/delete" onsubmit="return confirm('Delete this event?');">
                  <input type="hidden" name="_token" value="<?= htmlspecialchars($csrfToken ?? '') ?>">
                  <button class="btn btn-sm btn-outline-danger">Delete</button>
                </form>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>


