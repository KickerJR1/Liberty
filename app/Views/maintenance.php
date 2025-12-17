<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Maintenance</title>
  <link href="/assets/css/bootstrap.min.css" rel="stylesheet">
  <style>
    body { background: #f7f7f9; display: flex; align-items: center; justify-content: center; min-height: 100vh; }
    .card { max-width: 520px; }
    .maintenance-img { max-width: 100%; height: auto; }
  </style>
</head>
<body>
  <div class="card shadow-sm">
    <div class="card-body text-center">
      <img src="<?= htmlspecialchars($image ?? '/assets/images/Other/Rest.png') ?>" alt="Maintenance" class="maintenance-img mb-3">
      <h1 class="h4 mb-3">We'll be back soon</h1>
      <p class="text-muted mb-0">The site is currently down for maintenance. Please check back shortly.</p>
    </div>
  </div>
</body>
</html>
