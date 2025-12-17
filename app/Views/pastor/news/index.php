<?php
/**
 * This file is part of the Liberty Baptist application.
 *
 * This code was generated with the help and grace of God.
 *
 * @package  App\\Views
 * @brief    View for index.
 */
$defaultImage = $defaultImage ?? '/assets/img/news-default.png';
$csrf = $csrfToken ?? '';
?>
<div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
  <h3 class="mb-0">News</h3>
  <form class="d-flex align-items-center gap-2" method="get">
    <label class="form-label mb-0">Sort by</label>
    <select name="sort" class="form-select form-select-sm">
      <option value="date" <?= ($sort ?? 'date') === 'date' ? 'selected' : '' ?>>Date</option>
      <option value="author" <?= ($sort ?? 'date') === 'author' ? 'selected' : '' ?>>Author</option>
      <option value="title" <?= ($sort ?? 'date') === 'title' ? 'selected' : '' ?>>Title</option>
    </select>
    <select name="dir" class="form-select form-select-sm">
      <option value="desc" <?= ($dir ?? 'desc') === 'desc' ? 'selected' : '' ?>>Descending</option>
      <option value="asc" <?= ($dir ?? 'desc') === 'asc' ? 'selected' : '' ?>>Ascending</option>
    </select>
    <button class="btn btn-outline-secondary btn-sm" type="submit">Apply</button>
  </form>
  <?php if (!empty($canManage)): ?>
    <a href="/pastor/news/create" class="btn btn-primary btn-sm">
      <i class="bi bi-plus-lg"></i> New Article
    </a>
  <?php endif; ?>
</div>

<?php if (empty($articles)): ?>
  <div class="alert alert-info">No news articles yet.</div>
<?php else: ?>
  <div class="row g-3">
    <?php foreach ($articles as $article): ?>
      <?php $published = !empty($article['is_published']); ?>
      <div class="col-12 col-lg-6">
        <div class="card shadow-sm h-100">
          <div class="card-body d-flex flex-wrap gap-3">
            <div class="flex-grow-1" style="min-width: 220px;">
              <div class="d-flex justify-content-between align-items-center gap-2">
                <h5 class="card-title mb-1"><?= htmlspecialchars($article['title']) ?></h5>
                <?php if (!empty($canManage)): ?>
                  <span class="badge <?= $published ? 'bg-success' : 'bg-secondary' ?>">
                    <?= $published ? 'Published' : 'Draft' ?>
                  </span>
                <?php endif; ?>
              </div>
              <div class="text-muted small mb-2">
                <?= htmlspecialchars(date('M j, Y', strtotime($article['created_at']))) ?>
                &bull; <?= htmlspecialchars($article['author_name'] ?? 'Unknown') ?>
              </div>
              <p class="card-text text-truncate" style="-webkit-line-clamp: 3; -webkit-box-orient: vertical; display: -webkit-box; overflow: hidden;">
                <?= htmlspecialchars($article['excerpt'] ?: mb_substr(strip_tags($article['body']), 0, 200)) ?>
              </p>
              <div class="d-flex flex-wrap gap-2">
                <a href="/pastor/news/<?= htmlspecialchars($article['slug']) ?>" class="btn btn-outline-primary btn-sm">Read more</a>
                <?php if (!empty($canManage)): ?>
                  <a href="/pastor/news/<?= (int)$article['id'] ?>/edit" class="btn btn-outline-secondary btn-sm">
                    <i class="bi bi-pencil"></i> Edit
                  </a>
                  <form method="POST" action="/pastor/news/<?= (int)$article['id'] ?>/<?= $published ? 'unpublish' : 'publish' ?>" class="d-inline">
                    <input type="hidden" name="_token" value="<?= htmlspecialchars($csrf) ?>">
                    <button type="submit" class="btn btn-sm <?= $published ? 'btn-outline-warning' : 'btn-outline-success' ?>">
                      <?= $published ? 'Unpublish' : 'Publish' ?>
                    </button>
                  </form>
                <?php endif; ?>
              </div>
            </div>
            <div style="width:180px; height:120px; overflow:hidden; position:relative;" class="flex-shrink-0">
              <?php $img = $article['image_path'] ?: $defaultImage; ?>
              <img src="<?= htmlspecialchars($img) ?>" alt="" style="width:100%; height:100%; object-fit:cover;">
            </div>
          </div>
        </div>
      </div>
    <?php endforeach; ?>
  </div>
<?php endif; ?>
