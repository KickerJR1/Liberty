<?php
/**
 * This file is part of the Liberty Baptist application.
 *
 * This code was generated with the help and grace of God.
 *
 * @package  App\\Views
 * @brief    View for index.
 */
?>
<div class="d-flex justify-content-between align-items-center mb-4">
  <div>
    <h1 class="display-6 mb-1">Our Missionaries</h1>
    <p class="text-muted mb-0">Partnering with families serving around the world.</p>
  </div>
</div>

<?php if (empty($missionaries)): ?>
  <div class="alert alert-info">
    Missionary information is being updated. Please check back soon.
  </div>
<?php else: ?>
  <div class="row row-cols-1 row-cols-md-2 g-4">
    <?php foreach ($missionaries as $missionary): ?>
      <div class="col">
        <div class="card h-100 shadow-sm border-0">
          <div class="card-body">
            <div class="d-flex justify-content-between align-items-start mb-2">
              <div>
                <h4 class="mb-0 fw-bold" style="color:#1f5fbf;"><?= htmlspecialchars($missionary['name'] ?: 'Missionary') ?></h4>
                <?php if (!empty($missionary['family']) && !empty($canSeeDetails)): ?>
                  <small class="text-muted"><?= htmlspecialchars($missionary['family']) ?></small>
                <?php endif; ?>
              </div>
              <div class="text-end">
                <div class="d-flex align-items-center justify-content-end gap-2">
                  <?php if (!empty($missionary['country_image'])): ?>
                    <img src="/<?= ltrim(htmlspecialchars($missionary['country_image']), '/') ?>" alt="" style="height:24px;width:auto;">
                  <?php endif; ?>
                  <span class="badge bg-secondary"><?= htmlspecialchars($missionary['country_label'] ?? $missionary['country']) ?></span>
                </div>
                <?php if (!empty($missionary['country_continent'])): ?>
                  <div class="small text-muted"><?= htmlspecialchars($missionary['country_continent']) ?></div>
                <?php endif; ?>
                <?php if (!empty($missionary['country_map'])): ?>
                  <a class="btn btn-sm btn-outline-primary mt-2" href="<?= htmlspecialchars($missionary['country_map']) ?>" target="_blank" rel="noopener">Map It</a>
                <?php endif; ?>
              </div>
            </div>
            <?php if (!empty($missionary['field']) && !empty($canSeeDetails)): ?>
              <p class="fw-semibold mb-1"><?= htmlspecialchars($missionary['field']) ?></p>
            <?php endif; ?>
            <?php if (!empty($missionary['first_supported_at']) && !empty($canSeeDetails)): ?>
              <?php
                try {
                  $supportedYear = (new \DateTimeImmutable($missionary['first_supported_at']))->format('Y');
                } catch (\Throwable $e) {
                  $supportedYear = substr((string)$missionary['first_supported_at'], 0, 4);
                }
              ?>
              <p class="text-muted mb-1">
                First supported <?= htmlspecialchars($supportedYear) ?>
              </p>
            <?php endif; ?>
            <?php if (!empty($canSeeDetails) && !empty($missionary['bio'])): ?>
              <p class="mb-0"><?= nl2br(htmlspecialchars($missionary['bio'])) ?></p>
            <?php else: ?>
              <p class="text-muted mb-0">Additional details available to members.</p>
            <?php endif; ?>
            <?php if (!empty($canSeeDetails) && (!empty($missionary['email']) || !empty($missionary['phone']) || !empty($missionary['sending_church']))): ?>
              <hr class="mt-3 mb-3">
              <ul class="list-unstyled mb-0 small">
                <?php if (!empty($missionary['email'])): ?>
                  <li class="mb-1">
                    <i class="bi bi-envelope me-2"></i>
                    <a href="mailto:<?= htmlspecialchars($missionary['email']) ?>"><?= htmlspecialchars($missionary['email']) ?></a>
                  </li>
                <?php endif; ?>
                <?php if (!empty($missionary['phone'])): ?>
                  <li class="mb-1">
                    <i class="bi bi-telephone me-2"></i>
                    <a href="tel:<?= htmlspecialchars(preg_replace('/[^0-9+]/', '', $missionary['phone'])) ?>"><?= htmlspecialchars($missionary['phone']) ?></a>
                  </li>
                <?php endif; ?>
                <?php if (!empty($missionary['sending_church'])): ?>
                  <li class="mb-1">
                    <i class="bi bi-building me-2"></i>
                    <?= htmlspecialchars($missionary['sending_church']) ?>
                  </li>
                <?php endif; ?>
              </ul>
            <?php endif; ?>
            <?php
              $missionaryLetters = $letters[$missionary['id']] ?? [];
            ?>
            <?php if (empty($hideLetters) && !empty($missionaryLetters)): ?>
              <hr class="mt-3 mb-2">
              <h6 class="fw-semibold">Missionary Letters</h6>
              <ul class="list-unstyled mb-0 small">
                <?php foreach ($missionaryLetters as $letter): ?>
                  <?php
                    $label = $letter['title'] ?? $letter['original_filename'] ?? 'Letter';
                    $dateLabel = !empty($letter['uploaded_at'])
                      ? (new \DateTimeImmutable($letter['uploaded_at']))->format('M j, Y')
                      : '';
                  ?>
                  <li class="mb-1 d-flex align-items-center justify-content-between">
                    <div>
                      <i class="bi bi-file-earmark-text me-2"></i>
                      <a href="/assets/missionary_letters/<?= rawurlencode((string)$letter['stored_filename']) ?>" target="_blank" rel="noopener">
                        <?= htmlspecialchars($label) ?>
                      </a>
                    </div>
                    <?php if ($dateLabel): ?>
                      <span class="text-muted ms-2"><?= htmlspecialchars($dateLabel) ?></span>
                    <?php endif; ?>
                  </li>
                <?php endforeach; ?>
              </ul>
            <?php endif; ?>
          </div>
        </div>
      </div>
    <?php endforeach; ?>
  </div>
<?php endif; ?>



