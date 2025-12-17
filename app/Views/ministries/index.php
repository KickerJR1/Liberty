<?php
/**
 * This file is part of the Liberty Baptist application.
 *
 * This code was generated with the help and grace of God.
 *
 * @package  App\\Views
 * @brief    View for index.
 */
$events = $events ?? [];
  $showLeaderNames = $showLeaderNames ?? true;
?>

<div class="row align-items-center mb-4">
  <div class="col">
    <h1 class="display-5 fw-semibold mb-1">Our Ministries</h1>
    <p class="text-muted mb-0">Explore the teams and outreach opportunities that keep Liberty Baptist Church serving our community.</p>
  </div>
  <?php if (!empty($canManage)): ?>
    <div class="col-auto">
      <a href="/admin/ministries" class="btn btn-outline-primary">
        <i class="bi bi-gear"></i> Manage Ministries
      </a>
    </div>
  <?php endif; ?>
</div>

<?php if (empty($ministries)): ?>
  <div class="alert alert-info">
    We are gathering ministry details. Please check back soon for the latest opportunities to get involved.
  </div>
<?php else: ?>
  <div class="row row-cols-1 row-cols-md-2 g-4">
    <?php foreach ($ministries as $ministry): ?>
      <div class="col">
        <div class="card h-100 shadow-sm border-0">
          <div class="card-body d-flex flex-column">
            <div class="d-flex justify-content-between align-items-start mb-3">
              <div>
                <h4 class="mb-1 fw-bold" style="color:#12345b;"><?= htmlspecialchars($ministry['name']) ?></h4>
                <?php if (!empty($showLeaderNames)): ?>
                  <span class="badge bg-secondary">
                    <i class="bi bi-people-fill me-1"></i>
                    Lead: <?= htmlspecialchars($ministry['leader_name']) ?>
                  </span>
                <?php endif; ?>
              </div>
              <?php if (empty($ministry['is_active'])): ?>
                <span class="badge bg-warning text-dark">Inactive</span>
              <?php endif; ?>
            </div>
            <?php if (!empty($ministry['logo_path'])): ?>
              <div class="mb-3 text-center">
                <img src="<?= htmlspecialchars($ministry['logo_path']) ?>" alt="<?= htmlspecialchars($ministry['name']) ?> logo" class="img-fluid" style="max-height: 120px;">
              </div>
            <?php endif; ?>
            <div class="flex-grow-1 mb-3">
              <?= $ministry['description'] ?>
            </div>

            <?php $ministryEvents = $events[$ministry['id']] ?? []; ?>
            <?php if (!empty($ministryEvents)): ?>
              <div class="border-top pt-3">
                <h6 class="fw-semibold mb-3">
                  <i class="bi bi-calendar-event me-1 text-primary"></i>
                  Upcoming Opportunities
                </h6>
                <div class="table-responsive">
                  <table class="table table-sm align-middle mb-0">
                    <tbody>
                    <?php foreach ($ministryEvents as $event): ?>
                      <tr>
                        <td style="width:45%;">
                          <div class="fw-semibold"><?= htmlspecialchars($event['event_title']) ?></div>
                          <div class="text-muted small">
                            <?= htmlspecialchars((new \DateTimeImmutable($event['event_date']))->format('l, M j @ g:ia')) ?>
                          </div>
                        </td>
                        <td>
                      <?= $event['event_details'] ?>
                        </td>
                        <?php if (!empty($event['image_path'])): ?>
                          <td style="width:110px;">
                            <img src="<?= htmlspecialchars($event['image_path']) ?>" alt="Event photo" class="img-fluid rounded">
                          </td>
                        <?php endif; ?>
                      </tr>
                    <?php endforeach; ?>
                    </tbody>
                  </table>
                </div>
              </div>
            <?php else: ?>
              <div class="mt-auto text-muted small">
                Stay tuned for upcoming gatherings &mdash; check back soon!
              </div>
            <?php endif; ?>
          </div>
        </div>
      </div>
    <?php endforeach; ?>
  </div>
<?php endif; ?>
