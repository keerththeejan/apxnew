<?php

declare(strict_types=1);

?><!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <title>Forgot password</title>
  <link rel="preconnect" href="https://fonts.googleapis.com" />
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet" />
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet" crossorigin="anonymous">
  <link rel="stylesheet" href="<?= e(base_url('/assets/css/admin.css')) ?>" />
</head>
<body class="sf-auth-body">
  <div class="sf-auth-wrap">
    <p class="mb-3"><a href="<?= e(base_url('/admin/login')) ?>" class="sf-auth-back">← Back to login</a></p>
    <?php if (!empty($flashSuccess)): ?>
      <div class="alert alert-success"><?= e((string) $flashSuccess) ?></div>
    <?php endif; ?>
    <?php if (!empty($flashError)): ?>
      <div class="alert alert-danger"><?= e((string) $flashError) ?></div>
    <?php endif; ?>

    <div class="sf-auth-card">
      <div class="sf-auth-kicker">APX</div>
      <h1>Reset admin password</h1>
      <p class="sf-auth-lead">Enter your admin email. If an account exists, we will send a reset link (also logged to <code>storage/logs/mail.log</code> when mail is not configured).</p>
      <form method="post" action="<?= e(base_url('/admin/forgot-password')) ?>">
        <?= csrf_field() ?>
        <div class="mb-3">
          <label class="form-label" for="reset-email">Email</label>
          <input class="form-control" id="reset-email" name="email" type="email" required autocomplete="email" />
        </div>
        <button class="btn btn-primary w-100" type="submit">Send reset link</button>
      </form>
    </div>
  </div>
</body>
</html>
