<?php

declare(strict_types=1);

use App\Models\Admin;
use App\Models\AdminNotification;

$title = $title ?? 'APX Admin';
$pageKey = $pageKey ?? '';
$pageTitle = $pageTitle ?? 'Dashboard';
$crumb = $crumb ?? ('APX / ' . $pageTitle);

$adminRole = '';
$adminName = '';
$adminEmail = '';
$adminNotifications = [];
$adminNotificationCount = 0;
if (isset($_SESSION['admin_id'])) {
    try {
        $adm = Admin::findById((int) $_SESSION['admin_id']);
        if ($adm !== null) {
            $adminRole = strtolower(trim((string) ($adm['role'] ?? '')));
            $adminName = trim((string) ($adm['name'] ?? ''));
            $adminEmail = trim((string) ($adm['email'] ?? ''));
        }
    } catch (\Throwable $e) {
        error_log('[admin.layout] ' . $e->getMessage());
    }
    try {
        $adminNotificationCount = AdminNotification::unreadCount();
        foreach (AdminNotification::latest(8) as $note) {
            $adminNotifications[] = [
                'message' => (string) ($note['message'] ?? ''),
                'type' => (string) ($note['type'] ?? 'info'),
                'is_read' => (int) ($note['is_read'] ?? 0),
                'created_at' => (string) ($note['created_at'] ?? ''),
            ];
        }
    } catch (\Throwable $e) {
        error_log('[admin.layout.notifications] ' . $e->getMessage());
    }
}

$adminInitials = 'A';
if ($adminName !== '') {
    $parts = preg_split('/\s+/', $adminName) ?: [];
    $adminInitials = '';
    foreach (array_slice($parts, 0, 2) as $part) {
        $adminInitials .= strtoupper(substr((string) $part, 0, 1));
    }
    if ($adminInitials === '') {
        $adminInitials = 'A';
    }
}
$displayName = $adminName !== '' ? $adminName : 'Admin';

$adminAssetRoot = dirname(__DIR__, 3) . '/public/assets';
$adminCssVer = is_file($adminAssetRoot . '/css/admin.css') ? (string) filemtime($adminAssetRoot . '/css/admin.css') : '1';
$adminJsVer = is_file($adminAssetRoot . '/js/admin.js') ? (string) filemtime($adminAssetRoot . '/js/admin.js') : '1';
$renderedContent = '';
ob_start();
require $contentView;
$renderedContent = (string) ob_get_clean();
$fallbackContent = '';
if (preg_match('/<template\s+id=["\']page-content["\']\s*>([\s\S]*?)<\/template>/i', $renderedContent, $m) === 1) {
    $fallbackContent = (string) ($m[1] ?? '');
}

$fallbackMenu = [
    ['key' => 'dashboard', 'group' => 'Overview', 'icon' => 'bi-speedometer2', 'label' => 'Dashboard', 'href' => base_url('/admin')],
    ['key' => 'site', 'group' => 'Overview', 'icon' => 'bi-house-door', 'label' => 'Public Homepage', 'href' => base_url('/'), 'external' => true],
    ['key' => 'pages', 'group' => 'Website Management', 'icon' => 'bi-layout-text-window-reverse', 'label' => 'Manage Pages', 'href' => base_url('/admin/pages')],
    ['key' => 'banners', 'group' => 'Website Management', 'icon' => 'bi-image', 'label' => 'Home Banners', 'href' => base_url('/admin/banners')],
    ['key' => 'footer_gallery', 'group' => 'Website Management', 'icon' => 'bi-grid-3x3-gap', 'label' => 'Footer Gallery', 'href' => base_url('/admin/footer-gallery')],
    ['key' => 'navigation', 'group' => 'Website Management', 'icon' => 'bi-list-nested', 'label' => 'Menu Management', 'href' => base_url('/admin/navigation')],
    ['key' => 'services', 'group' => 'Website Management', 'icon' => 'bi-grid-1x2', 'label' => 'Services', 'href' => base_url('/admin/services')],
    ['key' => 'blog', 'group' => 'Website Management', 'icon' => 'bi-newspaper', 'label' => 'Blog / News', 'href' => base_url('/admin/blog')],
    ['key' => 'flights', 'group' => 'Travel Services', 'icon' => 'bi-airplane', 'label' => 'Flight Tickets', 'href' => base_url('/admin/flights')],
    ['key' => 'hotels', 'group' => 'Travel Services', 'icon' => 'bi-building', 'label' => 'Hotels', 'href' => base_url('/admin/hotels')],
    ['key' => 'visa', 'group' => 'Travel Services', 'icon' => 'bi-passport', 'label' => 'Visa Services', 'href' => base_url('/admin/visa')],
    ['key' => 'finance', 'group' => 'Travel Services', 'icon' => 'bi-cash-coin', 'label' => 'Finance Services', 'href' => base_url('/admin/finance')],
    ['key' => 'insurance', 'group' => 'Travel Services', 'icon' => 'bi-shield-check', 'label' => 'Insurance Plans', 'href' => base_url('/admin/insurance')],
    ['key' => 'vehicles', 'group' => 'Vehicle Management', 'icon' => 'bi-truck', 'label' => 'Vehicles', 'href' => base_url('/admin/vehicles')],
    ['key' => 'drivers', 'group' => 'Vehicle Management', 'icon' => 'bi-person-badge', 'label' => 'Drivers', 'href' => base_url('/admin/drivers')],
    ['key' => 'vehicle_pricing', 'group' => 'Vehicle Management', 'icon' => 'bi-currency-dollar', 'label' => 'Vehicle Pricing', 'href' => base_url('/admin/vehicle-pricing')],
    ['key' => 'vehicle_bookings', 'group' => 'Vehicle Management', 'icon' => 'bi-car-front', 'label' => 'Vehicle Bookings', 'href' => base_url('/admin/vehicle-bookings')],
    ['key' => 'vehicle_analytics', 'group' => 'Vehicle Management', 'icon' => 'bi-graph-up-arrow', 'label' => 'Vehicle Analytics', 'href' => base_url('/admin/vehicle-analytics')],
    ['key' => 'vehicle_availability', 'group' => 'Vehicle Management', 'icon' => 'bi-calendar-week', 'label' => 'Vehicle Availability', 'href' => base_url('/admin/vehicle-availability')],
    ['key' => 'vehicle_maintenance', 'group' => 'Vehicle Management', 'icon' => 'bi-wrench-adjustable-circle', 'label' => 'Vehicle Maintenance', 'href' => base_url('/admin/vehicle-maintenance')],
    ['key' => 'applications', 'group' => 'Operations', 'icon' => 'bi-inboxes', 'label' => 'Applications', 'href' => base_url('/admin/applications')],
    ['key' => 'bookings', 'group' => 'Operations', 'icon' => 'bi-ticket-perforated', 'label' => 'Service Bookings', 'href' => base_url('/admin/bookings')],
    ['key' => 'users', 'group' => 'Operations', 'icon' => 'bi-people', 'label' => 'Users', 'href' => base_url('/admin/users')],
    ['key' => 'enquiries', 'group' => 'Operations', 'icon' => 'bi-chat-dots', 'label' => 'Enquiries', 'href' => base_url('/admin/enquiries')],
    ['key' => 'quotes', 'group' => 'Operations', 'icon' => 'bi-calculator', 'label' => 'Quote Management', 'href' => base_url('/admin/quotes')],
    ['key' => 'settings', 'group' => 'Administration', 'icon' => 'bi-gear', 'label' => 'Settings', 'href' => base_url('/admin/settings')],
    ['key' => 'logout', 'group' => 'Administration', 'icon' => 'bi-box-arrow-right', 'label' => 'Logout', 'href' => base_url('/admin/logout')],
];
if ($adminRole === 'staff') {
    $fallbackMenu = array_values(array_filter($fallbackMenu, static fn(array $item): bool => !in_array($item['key'], ['settings', 'users'], true)));
} elseif ($adminRole === 'driver') {
    $fallbackMenu = array_values(array_filter($fallbackMenu, static fn(array $item): bool => in_array($item['key'], ['dashboard', 'vehicle_bookings', 'logout'], true)));
}

$crumbParts = array_values(array_filter(array_map('trim', explode('/', (string) $crumb)), static fn(string $part): bool => $part !== ''));

?><!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <base href="<?= e(rtrim(base_url('/'), '/') . '/') ?>" />
  <title><?= e($title) ?></title>
  <link rel="preconnect" href="https://fonts.googleapis.com" />
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet" />
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet" crossorigin="anonymous">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet" crossorigin="anonymous">
  <link rel="stylesheet" href="<?= e(base_url('/assets/css/admin.css')) ?>?v=<?= e($adminCssVer) ?>" />
  <?= $extraHead ?? '' ?>
</head>
<body data-page="<?= e((string) $pageKey) ?>" data-title="<?= e((string) $pageTitle) ?>" data-crumb="<?= e((string) $crumb) ?>">
  <div id="sfApp"><?php if (trim($fallbackContent) !== ''): ?>
    <a class="sf-skip" href="#sfMain">Skip to content</a>
    <div class="sf-app">
      <aside class="sf-sidebar" id="sfSidebar" aria-label="Sidebar navigation">
        <div class="sf-brand">
          <div class="sf-brand-lockup">
            <div class="sf-brand-mark" aria-hidden="true">APX</div>
            <div class="sf-brand-copy">
              <div class="sf-brand-title">APX</div>
              <div class="sf-brand-sub">Admin Console</div>
            </div>
          </div>
        </div>
        <nav class="sf-nav nav flex-column" role="navigation">
          <?php $lastGroup = ''; ?>
          <?php foreach ($fallbackMenu as $item): ?>
            <?php if (($item['group'] ?? '') !== $lastGroup): ?>
              <?php $lastGroup = (string) $item['group']; ?>
              <div class="sf-nav-label"><?= e($lastGroup) ?></div>
            <?php endif; ?>
            <a class="nav-link<?= $pageKey === $item['key'] ? ' active' : '' ?>" href="<?= e((string) $item['href']) ?>"<?= !empty($item['external']) ? ' target="_blank" rel="noopener noreferrer"' : '' ?><?= $pageKey === $item['key'] ? ' aria-current="page"' : '' ?>>
              <i class="bi <?= e((string) $item['icon']) ?>" aria-hidden="true"></i>
              <span class="sf-nav-text"><?= e((string) $item['label']) ?></span>
            </a>
          <?php endforeach; ?>
        </nav>
      </aside>
      <div class="sf-content" id="sfContent">
        <header class="sf-topbar">
          <div class="sf-topbar-inner">
            <div class="min-w-0">
              <h1 class="sf-page-title"><?= e((string) $pageTitle) ?></h1>
              <nav class="sf-breadcrumb" aria-label="Breadcrumb">
                <?php foreach ($crumbParts as $i => $part): ?>
                  <?php if ($i > 0): ?><span class="sf-crumb-sep" aria-hidden="true">/</span><?php endif; ?>
                  <span><?= e($part) ?></span>
                <?php endforeach; ?>
              </nav>
            </div>
            <div class="d-flex align-items-center gap-2">
              <span class="sf-avatar" aria-hidden="true"><?= e($adminInitials) ?></span>
              <span class="sf-user-name"><?= e($displayName) ?></span>
            </div>
          </div>
        </header>
        <main class="sf-main" id="sfMain" role="main"><?= $fallbackContent ?></main>
      </div>
    </div>
  <?php endif; ?></div>

  <?= $renderedContent ?>

  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js" crossorigin="anonymous"></script>
  <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js" crossorigin="anonymous"></script>
  <?= $extraScripts ?? '' ?>
  <script>window.__APX_BASE__ = <?= json_encode(rtrim(base_url('/'), '/'), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) ?>;</script>
  <script>window.__ADMIN_ROLE__ = <?= json_encode($adminRole, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) ?>;</script>
  <script>window.__ADMIN_NAME__ = <?= json_encode($adminName, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) ?>;</script>
  <script>window.__ADMIN_EMAIL__ = <?= json_encode($adminEmail, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) ?>;</script>
  <script>window.__ADMIN_NOTIFICATIONS__ = <?= json_encode($adminNotifications, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) ?>;</script>
  <script>window.__ADMIN_NOTIFICATION_COUNT__ = <?= (int) $adminNotificationCount ?>;</script>
  <script>
    (function () {
      function mountFallback() {
        var app = document.getElementById('sfApp');
        var tpl = document.getElementById('page-content');
        if (!app || !tpl || app.children.length > 0) return;
        app.innerHTML = '<main class="container py-4" id="sfMain"></main>';
        var host = app.querySelector('main');
        if (host && tpl.content) {
          host.appendChild(tpl.content.cloneNode(true));
        }
      }
      if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', mountFallback);
      } else {
        mountFallback();
      }
    })();
  </script>
  <script src="<?= e(base_url('/assets/js/admin.js')) ?>?v=<?= e($adminJsVer) ?>"></script>
</body>
</html>
