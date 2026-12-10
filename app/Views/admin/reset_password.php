<?php

declare(strict_types=1);

$token = (string) ($token ?? '');

?><!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <title>Set new password</title>
  <link rel="preconnect" href="https://fonts.googleapis.com" />
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet" />
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet" crossorigin="anonymous">
  <link rel="stylesheet" href="<?= e(base_url('/assets/css/admin.css')) ?>" />
</head>
<body class="sf-auth-body">
  <div class="sf-auth-wrap">
    <p class="mb-3"><a href="<?= e(base_url('/admin/login')) ?>" class="sf-auth-back">← Back to login</a></p>
    <?php if (!empty($flashError)): ?>
      <div class="alert alert-danger"><?= e((string) $flashError) ?></div>
    <?php endif; ?>

    <div class="sf-auth-card">
      <div class="sf-auth-kicker">APX</div>
      <h1>Choose a new password</h1>
      <form method="post" action="<?= e(base_url('/admin/reset-password')) ?>">
        <?= csrf_field() ?>
        <input type="hidden" name="token" value="<?= e($token) ?>" />
        <div class="mb-3">
          <label class="form-label" for="new-password">New password</label>
          <input class="form-control" id="new-password" name="password" type="password" required minlength="8" autocomplete="new-password" />
        </div>
        <div class="mb-3">
          <label class="form-label" for="confirm-password">Confirm</label>
          <input class="form-control" id="confirm-password" name="password_confirmation" type="password" required minlength="8" autocomplete="new-password" />
        </div>
        <button class="btn btn-primary w-100" type="submit">Update password</button>
      </form>
    </div>
  </div>
</body>
</html>
