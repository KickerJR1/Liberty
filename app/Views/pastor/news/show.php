<?php
/**
 * This file is part of the Liberty Baptist application.
 *
 * This code was generated with the help and grace of God.
 *
 * @package  App\\Views
 * @brief    View for show.
 */
$defaultImage = $defaultImage ?? '/assets/img/news-default.png';
$img = $article['image_path'] ?: $defaultImage;
$published = !empty($article['is_published']);
$csrf = $csrfToken ?? '';
?>
<div class="card shadow-sm">
  <div class="card-body">
    <div class="d-flex justify-content-between align-items-center mb-3">
      <div class="d-flex align-items-center gap-3 flex-wrap">
        <h3 class="mb-0"><?= htmlspecialchars($article['title']) ?></h3>
        <?php if (!empty($canManage)): ?>
          <span class="badge <?= $published ? 'bg-success' : 'bg-secondary' ?>">
            <?= $published ? 'Published' : 'Draft' ?>
          </span>
        <?php endif; ?>
      </div>
      <div class="d-flex align-items-center gap-2">
        <?php if (!empty($canManage) && !empty($article['id'])): ?>
          <form method="POST" action="/pastor/news/<?= (int)$article['id'] ?>/<?= $published ? 'unpublish' : 'publish' ?>">
            <input type="hidden" name="_token" value="<?= htmlspecialchars($csrf) ?>">
            <button class="btn btn-sm <?= $published ? 'btn-outline-warning' : 'btn-outline-success' ?>" type="submit">
              <?= $published ? 'Unpublish' : 'Publish' ?>
            </button>
          </form>
          <a href="/pastor/news/<?= (int)$article['id'] ?>/edit" class="btn btn-outline-primary btn-sm">
            <i class="bi bi-pencil"></i> Edit
          </a>
          <form method="POST" action="/pastor/news/<?= (int)$article['id'] ?>/delete" onsubmit="return confirm('Delete this article?');">
            <input type="hidden" name="_token" value="<?= htmlspecialchars($csrf) ?>">
            <button class="btn btn-outline-danger btn-sm" type="submit">
              <i class="bi bi-trash"></i> Delete
            </button>
          </form>
        <?php endif; ?>
        <a href="/pastor/news" class="btn btn-outline-secondary btn-sm">
          <i class="bi bi-arrow-left"></i> Back to News
        </a>
      </div>
    </div>
    <div class="text-muted small mb-3">
      <?= htmlspecialchars(date('M j, Y', strtotime($article['created_at']))) ?> &bull; <?= htmlspecialchars($article['author_name'] ?? 'Unknown') ?>
    </div>
    <?php if (!$published): ?>
      <div class="alert alert-warning">This article is not yet published. Only editors can view it.</div>
    <?php endif; ?>
    <div class="news-article-body">
      <img src="<?= htmlspecialchars($img) ?>" alt="" class="news-article-image">
      <?= \App\Support\HtmlSanitizer::clean($article['body'] ?? '') ?>
    </div>
  </div>
</div>
<style>
  .news-article-body {
    position: relative;
  }
  .news-article-image {
    float: left;
    max-width: 320px;
    width: 40%;
    height: auto;
    border-radius: 4px;
    margin: 0 30px 20px 0;
  }
  .news-article-body::after {
    content: '';
    display: block;
    clear: both;
  }
  @media (max-width: 768px) {
    .news-article-image {
      float: none;
      width: 100%;
      max-width: 100%;
      margin: 0 0 16px 0;
    }
  }
</style>
