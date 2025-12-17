<?php
?>
<div class="py-4">
  <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
    <h3 class="mb-0">Bible Adventures</h3>
  </div>

  <?php if (!empty($canManageExtras)): ?>
    <div class="card shadow-sm mb-4">
      <div class="card-body">
        <div class="d-flex flex-wrap gap-2">
          <a class="btn btn-outline-primary btn-sm" href="/bible/adventures/assignments">Assignments</a>
          <a class="btn btn-outline-primary btn-sm" href="/bible/adventures/dashboards">Dashboards</a>
          <a class="btn btn-outline-primary btn-sm" href="/bible/adventures/progress">Progress</a>
          <a class="btn btn-outline-primary btn-sm" href="/bible/adventures/book-order/admin">Book Order Admin</a>
          <a class="btn btn-outline-primary btn-sm" href="/bible/adventures/book-order/results">Book Order Results</a>
        </div>
      </div>
    </div>
  <?php endif; ?>

  <section class="mb-4">
    <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
      <h4 class="mb-0">Verses</h4>
      <div>
        <a class="btn btn-outline-primary btn-sm" href="/bible/adventures/play/fill-blanks">Play: Fill in the Blanks</a>
        <a class="btn btn-outline-primary btn-sm" href="/bible/adventures/play/reconstruct">Play: Reconstruction</a>
        <a class="btn btn-outline-primary btn-sm" href="/bible/adventures/play/reference-match">Play: Reference Match</a>
      </div>
    </div>

    <?php if (empty($groupId)): ?>
      <div class="alert alert-warning">
        Select your Bible Game Group on your profile page to see assignments (Profile -> Bible Game Group).
      </div>
    <?php endif; ?>

    <div class="card shadow-sm mb-3">
      <div class="card-body">
        <h5 class="card-title mb-2">This Week's Verse</h5>
        <?php if (!empty($assignment)): ?>
          <?php
            $bookName = '';
            foreach ($books as $b) {
              if ((int)$b['id'] === (int)$assignment['verse_book_id']) {
                $bookName = $b['name'];
                break;
              }
            }
            $ref = $bookName . ' ' . (int)$assignment['verse_chapter'] . ':' . (int)$assignment['verse_start_verse'];
            if (!empty($assignment['verse_end_verse']) && (int)$assignment['verse_end_verse'] !== (int)$assignment['verse_start_verse']) {
              $ref .= '-' . (int)$assignment['verse_end_verse'];
            }
          ?>
          <p class="mb-1"><strong>Group:</strong> <?= htmlspecialchars($assignment['group_name'] ?? '') ?></p>
          <p class="mb-1"><strong>Reference:</strong> <?= htmlspecialchars($ref) ?></p>
          <p class="text-muted mb-2"><strong>Week:</strong> <?= htmlspecialchars($assignment['week_start']) ?> to <?= htmlspecialchars($assignment['week_end']) ?></p>
          <div class="border rounded p-3 bg-light mb-0"><?= nl2br(htmlspecialchars($assignment['verse_text'] ?? '')) ?></div>
        <?php else: ?>
          <p class="text-muted mb-0">No verse assigned for your group this week.</p>
        <?php endif; ?>
      </div>
    </div>

    <div class="row g-3">
      <div class="col-md-6">
        <div class="card shadow-sm h-100">
          <div class="card-body">
            <h5 class="card-title">Game Modes</h5>
            <ul class="mb-0">
              <li><strong>Fill-in-the-Blanks:</strong> Missing words; MCQ or free-text.</li>
              <li><strong>Reconstruction:</strong> Drag/drop scrambled tiles.</li>
              <li><strong>Reference Match:</strong> Match references to verses.</li>
            </ul>
          </div>
        </div>
      </div>
      <div class="col-md-6">
        <div class="card shadow-sm h-100">
          <div class="card-body">
            <h5 class="card-title">Tips</h5>
            <ul class="mb-0">
              <li>Play any mode to log progress and streaks.</li>
              <li>Teachers can set weekly verses per group.</li>
              <li>Accuracy + speed = higher scores.</li>
              <li>Use Audio Trainer for listening practice.</li>
            </ul>
          </div>
        </div>
      </div>
    </div>
  </section>

  <section>
    <h4 class="mb-3">Games</h4>
    <div class="card shadow-sm">
      <div class="card-body">
        <div class="d-flex flex-column flex-lg-row align-items-start align-items-lg-center justify-content-between gap-3">
          <div>
            <h5 class="card-title mb-1">Book Order Drag-and-Drop</h5>
            <p class="mb-2 text-muted">
              Practice the canonical order of Bible books with timed rounds tailored for youth, teens, and adults.
            </p>
            <ul class="mb-0">
              <li>Pick OT, NT, or Full Bible levels.</li>
              <li>Drag books into order, beat the timer, and see your score.</li>
              <li>Perfect runs unlock higher levels.</li>
            </ul>
          </div>
          <a class="btn btn-primary" href="/games/book-order">Book Order</a>
        </div>
      </div>
    </div>
  </section>
</div>
