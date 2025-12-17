<?php
?>
<div class="py-5 text-center">
  <h1 class="display-6 mb-3"><?= htmlspecialchars($status ?? 'Error') ?></h1>
  <p class="lead mb-4"><?= htmlspecialchars($message ?: 'Something went wrong.') ?></p>
  <a href="/" class="btn btn-outline-secondary">Go Home</a>
</div>


