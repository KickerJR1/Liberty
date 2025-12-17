<?php
/**
 * This file is part of the Liberty Baptist application.
 *
 * This code was generated with the help and grace of God.
 *
 * @package  App\\Views
 * @brief    View for index.
 */
$isAuthenticated = isset($isAuthenticated) ? (bool)$isAuthenticated : false;
$canUseAdvancedFeatures = isset($canUseAdvancedFeatures) ? (bool)$canUseAdvancedFeatures : $isAuthenticated;
$searchSuffix = $searchTerm !== '' ? '&q=' . urlencode($searchTerm) : '';
?>
<div class="container py-4">
  <?php if (!empty($_GET['error'])): ?>
    <div class="alert alert-danger"><?= htmlspecialchars($_GET['error']) ?></div>
  <?php endif; ?>
  <div class="row g-4">
    <div class="col-lg-4">
      <div class="card shadow-sm h-100">
        <div class="card-body">
          <h5 class="card-title">Jump to Reference</h5>
          <form method="GET" action="/bible" class="row g-3">
            <div class="col-12">
              <label class="form-label">Book</label>
              <select name="book" class="form-select" onchange="this.form.submit()">
                <?php foreach ($books as $book): ?>
                  <option value="<?= (int)$book['id'] ?>" <?= $selectedBook === (int)$book['id'] ? 'selected' : '' ?>>
                    <?= htmlspecialchars($book['book']) ?>
                  </option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="col-12">
              <label class="form-label">Chapter</label>
              <select name="chapter" class="form-select" onchange="this.form.submit()">
                <?php foreach ($chapters as $chapter): ?>
                  <option value="<?= (int)$chapter ?>" <?= $selectedChapter === (int)$chapter ? 'selected' : '' ?>>
                    Chapter <?= (int)$chapter ?>
                  </option>
                <?php endforeach; ?>
              </select>
            </div>
          </form>
          <hr>
          <form method="GET" action="/bible">
            <input type="hidden" name="book" value="<?= (int)$selectedBook ?>">
            <input type="hidden" name="chapter" value="<?= (int)$selectedChapter ?>">
            <label class="form-label">Search Bible (keyword)</label>
            <div class="input-group">
              <input type="text" name="q" value="<?= htmlspecialchars($searchTerm) ?>" class="form-control" placeholder="e.g. faith">
              <button class="btn btn-outline-secondary">Search</button>
            </div>
          </form>
          <hr class="my-3">
          <?php if (!empty($searchResults)): ?>
            <div class="mt-3">
              <h6 class="text-muted text-uppercase small">Search Results</h6>
              <div class="list-group small" style="max-height: 250px; overflow: auto;">
                <?php foreach ($searchResults as $result): ?>
                  <a class="list-group-item list-group-item-action" href="/bible?book=<?= (int)$result['book'] ?>&chapter=<?= (int)$result['chapter'] ?><?= $searchSuffix ?>">
                    <strong><?= htmlspecialchars($result['book_name']) ?> <?= (int)$result['chapter'] ?>:<?= (int)$result['verse'] ?></strong>
                    <div class="text-muted"><?= htmlspecialchars(mb_strimwidth($result['text'], 0, 110, '...')) ?></div>
                  </a>
                <?php endforeach; ?>
              </div>
            </div>
          <?php elseif ($searchTerm !== ''): ?>
            <p class="text-muted small mt-3">No verses matched your search.</p>
          <?php endif; ?>
          <?php if ($canUseAdvancedFeatures): ?>
            <div class="d-flex justify-content-start mb-3">
              <button type="button" class="btn btn-sm" id="notesToggleButton" style="background-color: #f6e7a9; color: #4a3c00; border-color: #e4d48a;">
                <i class="bi bi-journal-text me-1"></i> My Notes
              </button>
            </div>
            <hr class="my-3">
          <?php endif; ?>
          <?php if ($canUseAdvancedFeatures): ?>
            <div class="card mt-4 shadow-sm border-0">
              <div class="card-body">
                <div class="d-flex justify-content-between align-items-center mb-2">
                  <h5 class="card-title mb-0">Intelligent Scripture Finder</h5>
                  <span class="badge text-bg-secondary">Beta</span>
                </div>
                <p class="text-muted small mb-3">
                  Describe what you are studying and we will suggest related passages and themes.
                </p>
                <form method="POST" action="/bible/ai-search" id="aiSearchForm" class="mb-2">
                  <input type="hidden" name="_token" value="<?= htmlspecialchars($csrfToken) ?>">
                  <div class="mb-2">
                    <textarea name="query" class="form-control form-control-sm" rows="2" placeholder="e.g. Encouragement when I feel anxious" required></textarea>
                  </div>
                  <div class="d-grid">
                    <button class="btn btn-primary btn-sm" type="submit">
                      <span class="ai-search-button-text">Analyze Topic</span>
                    </button>
                  </div>
                </form>
                <div id="aiSearchResults" class="small text-muted">
                  Try asking: "Scriptures about forgiveness and restoring relationships".
                </div>
              </div>
            </div>
          <?php else: ?>
            <div class="card mt-4 shadow-sm border-0">
              <div class="card-body">
                <div class="d-flex justify-content-between align-items-center mb-2">
                  <h5 class="card-title mb-0">Intelligent Scripture Finder</h5>
                  <span class="badge text-bg-secondary">Beta</span>
                </div>
                <p class="text-muted small mb-0">
                  Sign in with a full account to use AI-assisted Scripture suggestions. Guests can browse and keyword search above.
                </p>
              </div>
            </div>
          <?php endif; ?>
          <?php if ($canUseAdvancedFeatures): ?>
            <div class="card mt-4 shadow-sm border-0">
              <div class="card-body">
                <h5 class="card-title">Bookmarks</h5>
                <form method="POST" action="/bible/bookmarks" class="row g-2 mb-3">
                  <input type="hidden" name="_token" value="<?= htmlspecialchars($csrfToken) ?>">
                  <div class="col-6">
                    <label class="form-label">Book</label>
                    <select name="book" class="form-select form-select-sm" required>
                      <?php foreach ($books as $bookOption): ?>
                        <option value="<?= (int)$bookOption['id'] ?>" <?= $selectedBook === (int)$bookOption['id'] ? 'selected' : '' ?>>
                          <?= htmlspecialchars($bookOption['book']) ?>
                        </option>
                      <?php endforeach; ?>
                    </select>
                  </div>
                  <div class="col-3">
                    <label class="form-label">Chapter</label>
                    <select name="chapter" class="form-select form-select-sm" required>
                      <?php foreach ($chapters as $chapter): ?>
                        <option value="<?= (int)$chapter ?>" <?= (int)$chapter === (int)$selectedChapter ? 'selected' : '' ?>>
                          <?= (int)$chapter ?>
                        </option>
                      <?php endforeach; ?>
                    </select>
                  </div>
                  <div class="col-3">
                    <label class="form-label">Verse</label>
                    <select name="verse" class="form-select form-select-sm">
                      <option value="">(None)</option>
                      <?php foreach (($verseNumbers ?? []) as $vnum): ?>
                        <option value="<?= (int)$vnum ?>"><?= (int)$vnum ?></option>
                      <?php endforeach; ?>
                    </select>
                  </div>
                  <div class="col-12">
                    <label class="form-label">Label</label>
                    <input type="text" name="label" class="form-control form-control-sm">
                  </div>
                  <div class="col-12 text-end">
                    <button class="btn btn-sm btn-primary">Add Bookmark</button>
                  </div>
                </form>
                <?php if (!empty($userBookmarks)): ?>
                  <?php $bookNames = array_column($books, 'book', 'id'); ?>
                  <div class="row gy-2 align-items-center">
                    <div class="col-12">
                      <label class="form-label">Saved Bookmarks</label>
                      <select id="savedBookmarksSelect" class="form-select form-select-sm">
                        <option value="">Select a bookmark</option>
                        <?php foreach ($userBookmarks as $bookmark): ?>
                          <?php
                          $url = '/bible?book=' . (int)$bookmark['book'] . '&chapter=' . (int)$bookmark['chapter'];
                          $bookLabel = $bookNames[(int)$bookmark['book']] ?? ('Book ' . (int)$bookmark['book']);
                          $display = ($bookmark['label'] ?? 'Bookmark') . ' (' . $bookLabel . ', Ch ' . (int)$bookmark['chapter'] . (!empty($bookmark['verse']) ? ':' . (int)$bookmark['verse'] : '') . ')';
                          ?>
                          <option
                            value="<?= (int)$bookmark['id'] ?>"
                            data-url="<?= htmlspecialchars($url) ?>"
                            data-delete="/bible/bookmarks/<?= (int)$bookmark['id'] ?>/delete"
                            data-edit="/bible/bookmarks/<?= (int)$bookmark['id'] ?>/edit"
                            data-book="<?= (int)$bookmark['book'] ?>"
                            data-chapter="<?= (int)$bookmark['chapter'] ?>"
                            data-verse="<?= !empty($bookmark['verse']) ? (int)$bookmark['verse'] : '' ?>"
                            data-label="<?= htmlspecialchars($bookmark['label'] ?? '') ?>"
                          ><?= htmlspecialchars($display) ?></option>
                        <?php endforeach; ?>
                      </select>
                    </div>
                    <div class="col-12 d-flex gap-2">
                      <button type="button" id="openBookmarkBtn" class="btn btn-sm btn-outline-primary" disabled>Open</button>
                      <form id="deleteBookmarkForm" method="POST" class="mb-0 d-inline">
                        <input type="hidden" name="_token" value="<?= htmlspecialchars($csrfToken) ?>">
                        <button type="submit" class="btn btn-sm btn-outline-danger" disabled>Delete</button>
                      </form>
                      <button type="button" id="editBookmarkBtn" class="btn btn-sm btn-outline-secondary" disabled data-bs-toggle="modal" data-bs-target="#bookmarkEditModal">Modify</button>
                    </div>
                  </div>
                <?php else: ?>
                  <p class="text-muted small mb-0">No bookmarks yet.</p>
                <?php endif; ?>
              </div>
            </div>
            <div class="card mt-3 shadow-sm border-0">
              <div class="card-body">
                <h5 class="card-title">Reading Tracker</h5>
                <?php if (!empty($userProgress)): ?>
                  <p class="mb-2 text-muted">Last marked location: Book <?= (int)$userProgress['last_book'] ?>, Chapter <?= (int)$userProgress['last_chapter'] ?><?= !empty($userProgress['last_verse']) ? ':' . (int)$userProgress['last_verse'] : '' ?></p>
                <?php else: ?>
                  <p class="text-muted small">You have not marked any progress yet.</p>
                <?php endif; ?>
                <form method="POST" action="/bible/progress">
                  <input type="hidden" name="_token" value="<?= htmlspecialchars($csrfToken) ?>">
                  <input type="hidden" name="book" value="<?= (int)$selectedBook ?>">
                  <input type="hidden" name="chapter" value="<?= (int)$selectedChapter ?>">
                  <div class="row g-2">
                    <div class="col-4">
                      <label class="form-label">Verse</label>
                      <input type="number" name="verse" class="form-control form-control-sm" min="1" value="1">
                    </div>
                    <div class="col-8 d-flex align-items-end">
                      <button class="btn btn-sm btn-outline-primary w-100">Mark Current Location</button>
                    </div>
                  </div>
                </form>
              </div>
            </div>
          <?php endif; ?>
        </div>
      </div>
    </div>
    <div class="col-lg-8">
      <div class="card shadow-sm">
        <div class="card-body">
          <div class="d-flex justify-content-between flex-wrap gap-2 mb-3">
            <div>
              <?php
              $currentBook = array_values(array_filter($books, fn($b) => (int)$b['id'] === (int)$selectedBook))[0] ?? null;
              ?>
              <h4 class="mb-0"><?= htmlspecialchars($currentBook['book'] ?? 'Book') ?> <?= (int)$selectedChapter ?></h4>
            </div>
            <div class="btn-group">
              <a class="btn btn-outline-secondary btn-sm <?= $selectedChapter <= min($chapters) ? 'disabled' : '' ?>" href="/bible?book=<?= (int)$selectedBook ?>&chapter=<?= max(min($chapters), $selectedChapter - 1) ?><?= $searchSuffix ?>">Previous</a>
              <a class="btn btn-outline-secondary btn-sm <?= $selectedChapter >= max($chapters) ? 'disabled' : '' ?>" href="/bible?book=<?= (int)$selectedBook ?>&chapter=<?= min(max($chapters), $selectedChapter + 1) ?><?= $searchSuffix ?>">Next</a>
            </div>
          </div>
          <?php if ($canUseAdvancedFeatures): ?>
            <div class="mb-3 d-flex flex-wrap gap-2">
              <button class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#noteModal">
                <i class="bi bi-journal-plus"></i> Add Note
              </button>
              <button class="btn btn-sm btn-outline-secondary" data-bs-toggle="modal" data-bs-target="#bookmarkModal">
                <i class="bi bi-bookmark-plus"></i> Add Bookmark
              </button>
              <button class="btn btn-sm btn-outline-success" data-bs-toggle="modal" data-bs-target="#progressModal">
                <i class="bi bi-flag"></i> Mark Progress
              </button>
            </div>
          <?php endif; ?>
          <?php if (!$canUseAdvancedFeatures): ?>
            <p class="text-muted small mb-2">
              <?= $isAuthenticated
                ? 'Your account can read Scripture but cannot use notes, bookmarks, or progress tracking.'
                : 'Sign in to add notes, bookmarks, or track your reading progress.' ?>
            </p>
          <?php endif; ?>
          <?php if (empty($verses)): ?>
            <p class="text-muted">No verses available for this chapter.</p>
          <?php else: ?>
            <div class="bible-verses">
              <?php foreach ($verses as $verse): ?>
                <p><span class="fw-semibold text-primary"><?= (int)$verse['verse'] ?></span> <?= htmlspecialchars($verse['text']) ?></p>
              <?php endforeach; ?>
            </div>
          <?php endif; ?>
        </div>
        </div>
      </div>
    </div>
  </div>
</div>

<?php if ($canUseAdvancedFeatures): ?>
  <div id="notesPopup" class="notes-popup d-none">
    <div class="notes-popup-header d-flex justify-content-between align-items-center">
      <h5 class="mb-0">My Notes</h5>
      <button type="button" class="btn-close" aria-label="Close" id="notesCloseButton"></button>
    </div>
    <div class="notes-popup-body">
      <form method="POST" action="/bible/notes" class="mb-3">
        <input type="hidden" name="_token" value="<?= htmlspecialchars($csrfToken) ?>">
        <input type="hidden" name="book" value="<?= (int)$selectedBook ?>">
        <input type="hidden" name="chapter" value="<?= (int)$selectedChapter ?>">
        <div class="row g-2 align-items-center">
          <div class="col-4 col-md-3">
            <label class="form-label">Verse</label>
            <input type="number" name="verse" class="form-control form-control-sm" min="1" required>
          </div>
          <div class="col-8 col-md-9">
            <label class="form-label">Note</label>
            <textarea name="note_text" class="form-control form-control-sm" rows="2" required></textarea>
          </div>
        </div>
        <div class="text-end mt-2">
          <button class="btn btn-sm btn-primary">Save Note</button>
        </div>
      </form>
      <?php if (!empty($userNotes)): ?>
        <div class="list-group small">
          <?php foreach ($userNotes as $note): ?>
            <div class="list-group-item">
              <div class="d-flex justify-content-between align-items-start gap-3">
                <div>
                  <strong>Verse <?= (int)$note['verse'] ?></strong>
                  <p class="mb-1"><?= nl2br(htmlspecialchars($note['note_text'])) ?></p>
                </div>
                <form method="POST" action="/bible/notes/<?= (int)$note['id'] ?>/delete" onsubmit="return confirm('Delete this note?');">
                  <input type="hidden" name="_token" value="<?= htmlspecialchars($csrfToken) ?>">
                  <input type="hidden" name="book" value="<?= (int)$selectedBook ?>">
                  <input type="hidden" name="chapter" value="<?= (int)$selectedChapter ?>">
                  <button class="btn btn-sm btn-outline-danger">Delete</button>
                </form>
              </div>
            </div>
          <?php endforeach; ?>
        </div>
      <?php else: ?>
        <p class="text-muted small mb-0">No notes saved for this chapter.</p>
      <?php endif; ?>
    </div>
    <div class="notes-resize-handle"></div>
  </div>
<?php endif; ?>

<?php if ($canUseAdvancedFeatures): ?>
  <div class="modal fade" id="noteModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
      <div class="modal-content">
        <div class="modal-header">
          <h5 class="modal-title">Add Note</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
        </div>
        <div class="modal-body">
          <form method="POST" action="/bible/notes">
            <input type="hidden" name="_token" value="<?= htmlspecialchars($csrfToken) ?>">
            <input type="hidden" name="book" value="<?= (int)$selectedBook ?>">
            <input type="hidden" name="chapter" value="<?= (int)$selectedChapter ?>">
            <div class="mb-3">
              <label class="form-label">Verse</label>
              <input type="number" name="verse" class="form-control" min="1" required>
            </div>
            <div class="mb-3">
              <label class="form-label">Note</label>
              <textarea name="note_text" class="form-control" rows=3 required></textarea>
            </div>
            <div class="text-end">
              <button class="btn btn-primary">Save Note</button>
            </div>
          </form>
        </div>
      </div>
    </div>
  </div>

  <div class="modal fade" id="bookmarkModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
      <div class="modal-content">
        <div class="modal-header">
          <h5 class="modal-title">Add Bookmark</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
        </div>
        <div class="modal-body">
          <form method="POST" action="/bible/bookmarks">
            <input type="hidden" name="_token" value="<?= htmlspecialchars($csrfToken) ?>">
            <div class="row g-3">
              <div class="col-md-6">
                <label class="form-label">Book</label>
                <select name="book" class="form-select" required>
                  <?php foreach ($books as $bookOption): ?>
                    <option value="<?= (int)$bookOption['id'] ?>" <?= $selectedBook === (int)$bookOption['id'] ? 'selected' : '' ?>>
                      <?= htmlspecialchars($bookOption['book']) ?>
                    </option>
                  <?php endforeach; ?>
                </select>
              </div>
              <div class="col-md-6">
                <label class="form-label">Chapter</label>
                <select name="chapter" class="form-select" required>
                  <?php foreach ($chapters as $chapter): ?>
                    <option value="<?= (int)$chapter ?>" <?= (int)$chapter === (int)$selectedChapter ? 'selected' : '' ?>>
                      Chapter <?= (int)$chapter ?>
                    </option>
                  <?php endforeach; ?>
                </select>
              </div>
              <div class="col-md-6">
                <label class="form-label">Verse (optional)</label>
                <select name="verse" class="form-select">
                  <option value="">(None)</option>
                  <?php foreach (($verseNumbers ?? []) as $vnum): ?>
                    <option value="<?= (int)$vnum ?>"><?= (int)$vnum ?></option>
                  <?php endforeach; ?>
                </select>
              </div>
              <div class="col-md-6">
                <label class="form-label">Label</label>
                <input type="text" name="label" class="form-control">
              </div>
            </div>
            <div class="text-end mt-3">
              <button class="btn btn-primary">Save Bookmark</button>
            </div>
          </form>
        </div>
      </div>
    </div>
  </div>

  <div class="modal fade" id="progressModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
      <div class="modal-content">
        <div class="modal-header">
          <h5 class="modal-title">Mark Reading Progress</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
        </div>
        <div class="modal-body">
          <form method="POST" action="/bible/progress">
            <input type="hidden" name="_token" value="<?= htmlspecialchars($csrfToken) ?>">
            <div class="row g-3">
              <div class="col-md-4">
                <label class="form-label">Book</label>
                <select name="book" class="form-select" required>
                  <?php foreach ($books as $bookOption): ?>
                    <option value="<?= (int)$bookOption['id'] ?>" <?= $selectedBook === (int)$bookOption['id'] ? 'selected' : '' ?>>
                      <?= htmlspecialchars($bookOption['book']) ?>
                    </option>
                  <?php endforeach; ?>
                </select>
              </div>
              <div class="col-md-4">
                <label class="form-label">Chapter</label>
                <input type="number" name="chapter" class="form-control" value="<?= (int)$selectedChapter ?>" required>
              </div>
              <div class="col-md-4">
                <label class="form-label">Verse</label>
                <input type="number" name="verse" class="form-control" min="1" value="<?= !empty($userProgress['last_verse']) ? (int)$userProgress['last_verse'] : 1 ?>">
              </div>
            </div>
            <div class="text-end mt-3">
              <button class="btn btn-primary">Mark Progress</button>
            </div>
          </form>
        </div>
      </div>
    </div>
  </div>
<?php endif; ?>

<?php if ($canUseAdvancedFeatures): ?>
  <div class="modal fade" id="bookmarkEditModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
      <div class="modal-content">
        <div class="modal-header">
          <h5 class="modal-title">Modify Bookmark</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
        </div>
        <div class="modal-body">
          <form id="editBookmarkForm" method="POST" action="">
            <input type="hidden" name="_token" value="<?= htmlspecialchars($csrfToken) ?>">
            <div class="row g-3">
              <div class="col-md-6">
                <label class="form-label">Book</label>
                <select name="book" class="form-select" required>
                  <?php foreach ($books as $bookOption): ?>
                    <option value="<?= (int)$bookOption['id'] ?>"><?= htmlspecialchars($bookOption['book']) ?></option>
                  <?php endforeach; ?>
                </select>
              </div>
              <div class="col-md-6">
                <label class="form-label">Chapter</label>
                <input type="number" name="chapter" class="form-control" min="1" required>
              </div>
              <div class="col-md-6">
                <label class="form-label">Verse (optional)</label>
                <input type="number" name="verse" class="form-control" min="1">
              </div>
              <div class="col-md-6">
                <label class="form-label">Label</label>
                <input type="text" name="label" class="form-control">
              </div>
            </div>
            <div class="text-end mt-3">
              <button class="btn btn-primary">Save Changes</button>
            </div>
          </form>
        </div>
      </div>
    </div>
  </div>
<?php endif; ?>

<style>
.notes-popup {
  position: fixed;
  top: 80px;
  left: 40px;
  width: 420px;
  max-width: 90vw;
  max-height: 80vh;
  background: #ffffff;
  border: 1px solid #ced4da;
  border-radius: 0.5rem;
  box-shadow: 0 12px 30px rgba(0, 0, 0, 0.25);
  z-index: 1100;
}
.notes-popup-body {
  padding: 1rem;
  max-height: calc(80vh - 3rem);
  overflow: auto;
}
.notes-popup-header {
  cursor: move;
  padding: 0.75rem 1rem;
  border-bottom: 1px solid #e9ecef;
  background: #f8f9fa;
  border-radius: 0.5rem 0.5rem 0 0;
}
.notes-resize-handle {
  position: absolute;
  width: 16px;
  height: 16px;
  right: 8px;
  bottom: 8px;
  cursor: se-resize;
  background: linear-gradient(135deg, transparent 50%, #dee2e6 50%);
}
</style>

<script>
(() => {
  const toggleBtn = document.getElementById('notesToggleButton');
  const popup = document.getElementById('notesPopup');
  const closeBtn = document.getElementById('notesCloseButton');
  if (!toggleBtn || !popup) {
    return;
  }

  const header = popup.querySelector('.notes-popup-header');
  const resizeHandle = popup.querySelector('.notes-resize-handle');

  const clamp = (val, min) => Math.max(min, val);

  const hide = () => popup.classList.add('d-none');
  const toggle = () => popup.classList.toggle('d-none');

  toggleBtn.addEventListener('click', toggle);
  closeBtn?.addEventListener('click', hide);
  document.addEventListener('keydown', (evt) => {
    if (evt.key === 'Escape' && !popup.classList.contains('d-none')) {
      hide();
    }
  });

  let dragging = false;
  let dragOffsetX = 0;
  let dragOffsetY = 0;
  const onDragMove = (evt) => {
    if (!dragging) return;
    popup.style.left = clamp(evt.clientX - dragOffsetX, 8) + 'px';
    popup.style.top = clamp(evt.clientY - dragOffsetY, 8) + 'px';
  };
  const stopDrag = () => {
    dragging = false;
    document.removeEventListener('mousemove', onDragMove);
    document.removeEventListener('mouseup', stopDrag);
  };
  header?.addEventListener('mousedown', (evt) => {
    dragging = true;
    dragOffsetX = evt.clientX - popup.offsetLeft;
    dragOffsetY = evt.clientY - popup.offsetTop;
    document.addEventListener('mousemove', onDragMove);
    document.addEventListener('mouseup', stopDrag);
    evt.preventDefault();
  });

  let resizing = false;
  let startW = 0;
  let startH = 0;
  let startX = 0;
  let startY = 0;
  const onResizeMove = (evt) => {
    if (!resizing) return;
    const newW = clamp(startW + (evt.clientX - startX), 300);
    const newH = clamp(startH + (evt.clientY - startY), 220);
    popup.style.width = newW + 'px';
    popup.style.height = newH + 'px';
  };
  const stopResize = () => {
    resizing = false;
    document.removeEventListener('mousemove', onResizeMove);
    document.removeEventListener('mouseup', stopResize);
  };
  resizeHandle?.addEventListener('mousedown', (evt) => {
    resizing = true;
    startW = popup.offsetWidth;
    startH = popup.offsetHeight;
    startX = evt.clientX;
    startY = evt.clientY;
    document.addEventListener('mousemove', onResizeMove);
    document.addEventListener('mouseup', stopResize);
    evt.preventDefault();
  });
})();
</script>

<script>
(function () {
  const form = document.getElementById('aiSearchForm');
  const results = document.getElementById('aiSearchResults');
  const STORAGE_KEY = 'bible_ai_results';
  if (!form || !results) {
    return;
  }

  const buttonText = form.querySelector('.ai-search-button-text');
  const originalButtonText = buttonText ? buttonText.textContent : '';
  restoreCachedResults();

  form.addEventListener('submit', async (event) => {
    event.preventDefault();
    if (!form.querySelector('textarea[name="query"]').value.trim()) {
      results.textContent = 'Please enter a question or topic.';
      return;
    }

    const formData = new FormData(form);
    toggleLoading(true);
    try {
      const response = await fetch(form.action, {
        method: 'POST',
        headers: {
          'X-Requested-With': 'XMLHttpRequest',
        },
        body: formData,
      });
      const payload = await response.json();
      if (!response.ok || payload.error) {
        showError(payload.error || 'Unable to analyze your question right now.');
        return;
      }
      renderResults(payload);
    } catch (error) {
      showError('Unable to analyze your question right now.');
    } finally {
      toggleLoading(false);
    }
  });

  function toggleLoading(isLoading) {
    const button = form.querySelector('button[type="submit"]');
    if (!button) {
      return;
    }
    button.disabled = isLoading;
    if (buttonText) {
      buttonText.textContent = isLoading ? 'Analyzingâ€¦' : originalButtonText;
    }
  }

  function showError(message) {
    results.classList.remove('text-muted');
    results.classList.add('text-danger');
    results.innerHTML = message;
  }

  function renderResults(payload, options = {}) {
    results.classList.remove('text-danger');
    results.classList.add('text-muted');
    if (payload.themes && payload.themes.length) {
      results.innerHTML = payload.themes.map(renderTheme).join('');
      persistResults(payload, options);
      return;
    }
    if (payload.verses && payload.verses.length) {
      results.innerHTML = renderVerses(payload.verses);
      persistResults(payload, options);
      return;
    }
    results.textContent = payload.message || 'No insights available yet.';
    persistResults(payload, options);
  }

  function renderTheme(theme) {
    const versesHtml = theme.verses && theme.verses.length
      ? `<ul class="list-unstyled mb-0">${theme.verses.map(renderVerseItem).join('')}</ul>`
      : '<p class="mb-0 text-muted">No specific verses found for this theme.</p>';
    const matches = theme.matches && theme.matches.length
      ? `<span class="badge bg-light text-dark border ms-2">Matched: ${escapeHtml(theme.matches.join(', '))}</span>`
      : '';
    return `
      <div class="mb-3">
        <div class="d-flex align-items-center mb-1">
          <span class="fw-semibold">${escapeHtml(theme.title)}</span>
          ${matches}
        </div>
        <p class="mb-2">${escapeHtml(theme.insight ?? '')}</p>
        ${versesHtml}
      </div>
    `;
  }

  function renderVerses(verses) {
    return `
      <div>
        <p class="fw-semibold mb-2">Related Verses</p>
        <ul class="list-unstyled mb-0">
          ${verses.map(renderVerseItem).join('')}
        </ul>
      </div>
    `;
  }

  function renderVerseItem(verse) {
    const bookName = escapeHtml(verse.book_name ?? '');
    const chapterNumber = Number(verse.chapter) || '';
    const verseNumber = Number(verse.verse) || '';
    const referenceText = `${bookName} ${chapterNumber}${verseNumber ? ':' + verseNumber : ''}`.trim();
    const bookId = Number(verse.book);
    const chapterId = Number(verse.chapter);
    const hasLink = Number.isFinite(bookId) && bookId > 0 && Number.isFinite(chapterId) && chapterId > 0;
    const verseLink = hasLink ? `/bible?book=${bookId}&chapter=${chapterId}` : null;
    const referenceHtml = verseLink
      ? `<a href="${verseLink}" class="text-decoration-none">${referenceText}</a>`
      : referenceText;
    return `
      <li class="mb-2">
        <strong>${referenceHtml}</strong>
        <div>${escapeHtml(verse.text ?? '')}</div>
      </li>
    `;
  }

  function escapeHtml(value) {
    return String(value ?? '')
      .replace(/&/g, '&amp;')
      .replace(/</g, '&lt;')
      .replace(/>/g, '&gt;')
      .replace(/"/g, '&quot;')
      .replace(/'/g, '&#039;');
  }

  function persistResults(payload, options) {
    if (options.persist === false) {
      return;
    }
    try {
      sessionStorage.setItem(STORAGE_KEY, JSON.stringify(payload));
    } catch (error) {
      // Ignore storage errors silently.
    }
  }

  function restoreCachedResults() {
    try {
      const cached = sessionStorage.getItem(STORAGE_KEY);
      if (!cached) {
        return;
      }
      const payload = JSON.parse(cached);
      if (payload && typeof payload === 'object') {
        renderResults(payload, { persist: false });
      }
    } catch (error) {
      // Ignore corrupted cache.
    }
  }
})();
</script>

<?php if ($canUseAdvancedFeatures): ?>
<script>
(function () {
  const select = document.getElementById('savedBookmarksSelect');
  const openBtn = document.getElementById('openBookmarkBtn');
  const deleteForm = document.getElementById('deleteBookmarkForm');
  const deleteBtn = deleteForm?.querySelector('button[type="submit"]');
  const editBtn = document.getElementById('editBookmarkBtn');
  const editModal = document.getElementById('bookmarkEditModal');
  const editForm = document.getElementById('editBookmarkForm');

  if (!select || !openBtn || !deleteForm || !deleteBtn || !editBtn || !editModal || !editForm) {
    return;
  }

  function updateControls() {
    const option = select.options[select.selectedIndex];
    const hasValue = !!select.value;
    openBtn.disabled = !hasValue;
    deleteBtn.disabled = !hasValue;
    editBtn.disabled = !hasValue;
    if (!hasValue) {
      deleteForm.removeAttribute('action');
      return;
    }
    const url = option.getAttribute('data-url') || '#';
    const del = option.getAttribute('data-delete') || '';
    openBtn.dataset.url = url;
    deleteForm.action = del;
  }

  select.addEventListener('change', updateControls);
  openBtn.addEventListener('click', () => {
    const url = openBtn.dataset.url;
    if (url) {
      window.location.href = url;
    }
  });

  editBtn.addEventListener('click', () => {
    const option = select.options[select.selectedIndex];
    if (!option || !select.value) return;
    const editAction = option.getAttribute('data-edit') || '';
    const book = option.getAttribute('data-book') || '';
    const chapter = option.getAttribute('data-chapter') || '';
    const verse = option.getAttribute('data-verse') || '';
    const label = option.getAttribute('data-label') || '';
    editForm.action = editAction;
    editForm.querySelector('select[name=\"book\"]').value = book;
    editForm.querySelector('input[name=\"chapter\"]').value = chapter;
    editForm.querySelector('input[name=\"verse\"]').value = verse;
    editForm.querySelector('input[name=\"label\"]').value = label;
  });

  updateControls();
})();
</script>
<?php endif; ?>

