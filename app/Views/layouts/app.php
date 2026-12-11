<?php

declare(strict_types=1);

$title = $title ?? 'APX';
$settings = $settings ?? [];
$defaultLocale = $defaultLocale ?? 'en';
$defaultTheme = $defaultTheme ?? 'light';
$themeClientConfig = $themeClientConfig ?? [];
$themeCssVars = $themeCssVars ?? '';
$metaDescription = $metaDescription ?? '';
$bodyClass = trim((string) ($bodyClass ?? ''));
$tm = isset($themeClientConfig['themeMode']) ? (string) $themeClientConfig['themeMode'] : 'light';
$bodyClass = trim($bodyClass . ' theme-' . ($defaultTheme === 'dark' ? 'dark' : 'light'));

$flashErrors = $_SESSION['flash_errors'] ?? [];
$flashOld = $_SESSION['flash_old'] ?? [];
$flashSuccess = $_SESSION['flash_success'] ?? null;
$flashError = $_SESSION['flash_error'] ?? null;

unset($_SESSION['flash_errors'], $_SESSION['flash_old'], $_SESSION['flash_success'], $_SESSION['flash_error']);
?><!doctype html>
<html lang="<?= e((string) $defaultLocale) ?>" class="apx-root" data-bs-theme="<?= e((string) $defaultTheme) ?>" data-theme="<?= e((string) $defaultTheme) ?>" data-theme-mode="<?= e($tm) ?>">
<head>
  <meta charset="utf-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <base href="<?= e(rtrim(base_url('/'), '/') . '/') ?>" />
  <title><?= e($title) ?></title>
  <?php if (trim($metaDescription) !== ''): ?>
  <meta name="description" content="<?= e($metaDescription) ?>" />
  <?php endif; ?>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet" crossorigin="anonymous">
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" crossorigin="anonymous" />
  <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" crossorigin="anonymous" />
  <style><?= $themeCssVars !== '' ? $themeCssVars : '' ?></style>
  <link rel="stylesheet" href="<?= e(base_url('/css/style.css')) ?>?v=<?= time() ?>" />
  <link rel="stylesheet" href="<?= e(base_url('/css/apx-premium.css')) ?>?v=<?= (int) (@filemtime(dirname(__DIR__, 3) . '/css/apx-premium.css') ?: time()) ?>" />
  <?php if (str_contains($bodyClass, 'page-hotels')): ?>
  <link rel="stylesheet" href="<?= e(base_url('/css/hotel.css')) ?>?v=<?= (int) (@filemtime(dirname(__DIR__, 3) . '/css/hotel.css') ?: time()) ?>" />
  <link rel="preload" as="image" href="<?= e(base_url('/images/hotel-hero.jpg')) ?>" imagesrcset="<?= e(base_url('/images/hotel-hero-sm.jpg')) ?> 960w, <?= e(base_url('/images/hotel-hero.jpg')) ?> 1280w" imagesizes="100vw" />
  <?php endif; ?>
  <?php if (str_contains($bodyClass, 'page-insurance')): ?>
  <link rel="stylesheet" href="<?= e(base_url('/css/insurance.css')) ?>?v=<?= (int) (@filemtime(dirname(__DIR__, 3) . '/css/insurance.css') ?: time()) ?>" />
  <link rel="preload" as="image" href="<?= e(base_url('/images/insurance-hero.jpg')) ?>" imagesrcset="<?= e(base_url('/images/insurance-hero-sm.jpg')) ?> 960w, <?= e(base_url('/images/insurance-hero.jpg')) ?> 1280w" imagesizes="100vw" />
  <?php endif; ?>
  <?php if (str_contains($bodyClass, 'page-visas')): ?>
  <link rel="stylesheet" href="<?= e(base_url('/css/visa.css')) ?>?v=<?= (int) (@filemtime(dirname(__DIR__, 3) . '/css/visa.css') ?: time()) ?>" />
  <link rel="preload" as="image" href="<?= e(base_url('/images/visa-hero.jpg')) ?>" imagesrcset="<?= e(base_url('/images/visa-hero-sm.jpg')) ?> 960w, <?= e(base_url('/images/visa-hero.jpg')) ?> 1280w" imagesizes="100vw" />
  <?php endif; ?>
  <?php if (str_contains($bodyClass, 'page-vehicle')): ?>
  <link rel="stylesheet" href="<?= e(base_url('/css/vehicle.css')) ?>?v=<?= (int) (@filemtime(dirname(__DIR__, 3) . '/css/vehicle.css') ?: time()) ?>" />
  <link rel="preload" as="image" href="<?= e(base_url('/images/footer-gallery-car.jpg')) ?>" />
  <?php endif; ?>
  <?php if (str_contains($bodyClass, 'page-quote')): ?>
  <link rel="stylesheet" href="<?= e(base_url('/css/quote.css')) ?>?v=<?= (int) (@filemtime(dirname(__DIR__, 3) . '/css/quote.css') ?: time()) ?>" />
  <link rel="preload" as="image" href="<?= e(base_url('/images/hotel-hero.jpg')) ?>" imagesrcset="<?= e(base_url('/images/hotel-hero-sm.jpg')) ?> 960w, <?= e(base_url('/images/hotel-hero.jpg')) ?> 1280w" imagesizes="100vw" />
  <?php endif; ?>
  <?php if (str_contains($bodyClass, 'page-travels')): ?>
  <link rel="stylesheet" href="<?= e(base_url('/css/travels.css')) ?>?v=<?= (int) (@filemtime(dirname(__DIR__, 3) . '/css/travels.css') ?: time()) ?>" />
  <link rel="preload" as="image" href="<?= e(base_url('/images/footer-gallery-car.jpg')) ?>" />
  <?php endif; ?>
  <?php if (str_contains($bodyClass, 'page-home')): ?>
  <?php
    $heroPreload = '';
    if (!empty($homeBanners[0]['desktop_image_path'])) {
        $heroPreload = (string) $homeBanners[0]['desktop_image_path'];
    } elseif (!empty($homeBanners[0]['image_path'])) {
        $heroPreload = (string) $homeBanners[0]['image_path'];
    }
  ?>
  <?php if ($heroPreload !== ''): ?>
  <link rel="preload" as="image" href="<?= e(base_url(ltrim($heroPreload, '/'))) ?>" imagesizes="100vw" />
  <?php endif; ?>
  <?php endif; ?>
  <?php if (str_contains($bodyClass, 'page-blog')): ?>
  <link rel="stylesheet" href="<?= e(base_url('/css/blog.css')) ?>?v=<?= (int) (@filemtime(dirname(__DIR__, 3) . '/css/blog.css') ?: time()) ?>" />
  <?php if (str_contains($bodyClass, 'page-blog-index')): ?>
  <link rel="preload" as="image" href="<?= e(base_url('/images/hotel-hero.jpg')) ?>" imagesrcset="<?= e(base_url('/images/hotel-hero-sm.jpg')) ?> 960w, <?= e(base_url('/images/hotel-hero.jpg')) ?> 1280w" imagesizes="100vw" />
  <?php endif; ?>
  <?php endif; ?>
  <script type="application/json" id="apx-public-config"><?= e(json_encode($themeClientConfig, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)) ?></script>
</head>
<body class="tms-body<?= $bodyClass !== '' ? ' ' . e($bodyClass) : '' ?>">
  <?php require __DIR__ . '/../partials/header.php'; ?>

  <main id="main-content" tabindex="-1">
    <?php if ($flashSuccess): ?>
      <div class="container pt-3"><div class="alert alert-success mb-0"><?= e((string) $flashSuccess) ?></div></div>
    <?php endif; ?>
    <?php if ($flashError): ?>
      <div class="container pt-3"><div class="alert alert-danger mb-0"><?= e((string) $flashError) ?></div></div>
    <?php endif; ?>

    <?php require $contentView; ?>
  </main>

  <?php require __DIR__ . '/../partials/footer.php'; ?>

  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js" crossorigin="anonymous"></script>
  <script src="<?= e(base_url('/js/theme-clock.js')) ?>?v=<?= time() ?>"></script>
  <script src="<?= e(base_url('/js/script.js')) ?>?v=<?= time() ?>"></script>
  <?php if (str_contains($bodyClass, 'page-blog')): ?>
  <script src="<?= e(base_url('/js/blog.js')) ?>?v=<?= (int) (@filemtime(dirname(__DIR__, 3) . '/js/blog.js') ?: time()) ?>"></script>
  <?php endif; ?>
  <?php if (str_contains($bodyClass, 'page-travels')): ?>
  <script src="<?= e(base_url('/js/travels.js')) ?>?v=<?= (int) (@filemtime(dirname(__DIR__, 3) . '/js/travels.js') ?: time()) ?>"></script>
  <?php endif; ?>
  <script>
    (function(){
      var forms = document.querySelectorAll('.needs-validation');
      Array.prototype.slice.call(forms).forEach(function(form){
        form.addEventListener('submit', function(event){
          if (!form.checkValidity()) {
            event.preventDefault();
            event.stopPropagation();
          }
          form.classList.add('was-validated');
        }, false);
      });
    })();
  </script>
</body>
</html>
