<?php

declare(strict_types=1);

?><!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <title>Admin Login</title>
  <link rel="preconnect" href="https://fonts.googleapis.com" />
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet" />
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet" crossorigin="anonymous">
  <link rel="stylesheet" href="<?= e(base_url('/assets/css/admin.css')) ?>" />
</head>
<body class="sf-auth-body">
  <div class="sf-auth-wrap">
    <p class="mb-3"><a href="<?= e(base_url('/')) ?>" class="sf-auth-back">← Back to website</a></p>
    <?php if (!empty($flashError)): ?>
      <div class="alert alert-danger"><?= e((string) $flashError) ?></div>
    <?php endif; ?>

    <div class="sf-auth-card">
      <div class="sf-auth-kicker">APX</div>
      <h1>Admin Login</h1>
      <p class="sf-auth-lead">Sign in to manage travel services, applications, and bookings.</p>
      <form method="post" action="<?= e(base_url('/admin/login')) ?>">
        <?= csrf_field() ?>
        <div class="mb-3">
          <label class="form-label" for="admin-email">Email</label>
          <input class="form-control" id="admin-email" name="email" type="email" required autocomplete="username" />
        </div>
        <div class="mb-3">
          <label class="form-label" for="admin-password">Password</label>
          <input class="form-control" id="admin-password" name="password" type="password" required autocomplete="current-password" />
        </div>
        <button class="btn btn-primary w-100" type="submit">Sign in</button>
        <p class="mt-3 mb-0 small text-center"><a href="<?= e(base_url('/admin/forgot-password')) ?>" class="sf-auth-back">Forgot password?</a></p>
      </form>
    </div>
  </div>
</body>
</html>
