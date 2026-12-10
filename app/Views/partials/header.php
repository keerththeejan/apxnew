<?php

declare(strict_types=1);

$settings = $settings ?? [];
$socialLinks = $socialLinks ?? \App\Services\SiteConfig::socialLinks();
$navMenu = $navMenu ?? ['links' => [], 'ctas' => []];
$navCurrentKey = $navCurrentKey ?? \App\Models\NavItem::currentRequestNavKey();

if (!function_exists('apx_nav_branch_active')) {
    function apx_nav_branch_active(array $item, string $currentKey): bool
    {
        if (\App\Models\NavItem::itemNavKey($item) === $currentKey) {
            return true;
        }
        foreach ($item['children'] ?? [] as $ch) {
            if (apx_nav_branch_active($ch, $currentKey)) {
                return true;
            }
        }

        return false;
    }
}

if (!function_exists('apx_nav_icon_html')) {
    function apx_nav_icon_html(?string $icon, ?string $label = null): string
    {
        if ($icon === null || $icon === '') {
            return '';
        }
        $icon = trim($icon);
        if ($label !== null && strcasecmp(trim($label), $icon) === 0) {
            return '';
        }
        if (str_starts_with($icon, 'bi ')) {
            return '<i class="' . e($icon) . ' me-1" aria-hidden="true"></i>';
        }
        if (str_starts_with($icon, 'bi-')) {
            return '<i class="bi ' . e($icon) . ' me-1" aria-hidden="true"></i>';
        }

        return '<span class="me-1" aria-hidden="true">' . e($icon) . '</span>';
    }
}

$logoPath = (string) ($settings['site_logo_path'] ?? '/images/logo.png');
$themeEnabled = (($settings['theme_enabled'] ?? '1') === '1');
$themeSwitcherEnabled = (($settings['theme_switcher_enabled'] ?? '1') === '1');
$clockEnabled = (($settings['clock_enabled'] ?? '0') === '1');
$waNumber = (string) ($settings['whatsapp_number'] ?? '');
$waDigits = preg_replace('/\D/', '', $waNumber) ?? '';
$navLinks = $navMenu['links'] ?? [];
$navCtas = $navMenu['ctas'] ?? [];

/** When nav_items is empty or missing, show a standard primary menu so the bar is never blank. */
if ($navLinks === []) {
    $navLinks = [
        ['id' => 0, 'label' => 'Flight Ticket', 'url' => '/flights', 'open_new_tab' => 0, 'icon' => null, 'children' => []],
        ['id' => 0, 'label' => 'About', 'url' => '/about', 'open_new_tab' => 0, 'icon' => null, 'children' => []],
        ['id' => 0, 'label' => 'Contact', 'url' => '/contact', 'open_new_tab' => 0, 'icon' => null, 'children' => []],
        ['id' => 0, 'label' => 'Get a quote', 'url' => '/quote', 'open_new_tab' => 0, 'icon' => null, 'children' => []],
        ['id' => 0, 'label' => 'Vehicle booking', 'url' => '/vehicle-booking', 'open_new_tab' => 0, 'icon' => null, 'children' => []],
        ['id' => 0, 'label' => 'Visa', 'url' => '/visas', 'open_new_tab' => 0, 'icon' => null, 'children' => []],
        ['id' => 0, 'label' => 'Finance', 'url' => '/flights#finance', 'open_new_tab' => 0, 'icon' => null, 'children' => []],
        ['id' => 0, 'label' => 'Insurance', 'url' => '/insurance', 'open_new_tab' => 0, 'icon' => null, 'children' => []],
        ['id' => 0, 'label' => 'Hotel', 'url' => '/hotels', 'open_new_tab' => 0, 'icon' => null, 'children' => []],
        ['id' => 0, 'label' => 'News', 'url' => '/blog', 'open_new_tab' => 0, 'icon' => null, 'children' => []],
    ];
}

// Ensure Vehicle booking link is visible even when nav_items exists but lacks it.
$vehicleModuleEnabled = (($settings['vehicle_booking_module_enabled'] ?? '1') === '1');
if ($vehicleModuleEnabled) {
    $hasVehicleNav = false;
    foreach ($navLinks as $nl) {
        $u = strtolower(trim((string) ($nl['url'] ?? '')));
        if ($u === '/vehicle-booking' || $u === 'vehicle-booking' || $u === '/vehicle-booking/') {
            $hasVehicleNav = true;
            break;
        }
    }
    if (!$hasVehicleNav) {
        $navLinks[] = [
            'id' => 0,
            'label' => 'Vehicle booking',
            'url' => '/vehicle-booking',
            'open_new_tab' => 0,
            'icon' => null,
            'children' => [],
        ];
    }
}

// Ensure Quote link is visible even when nav_items exists but lacks it.
$hasQuoteNav = false;
foreach ($navLinks as $nl) {
    $u = strtolower(trim((string) ($nl['url'] ?? '')));
    if (
        $u === '/quote' || $u === 'quote' || $u === '/quote/' ||
        $u === '/#get-quote' || $u === '#get-quote'
    ) {
        $hasQuoteNav = true;
        break;
    }
}
if (!$hasQuoteNav) {
    $navLinks[] = [
        'id' => 0,
        'label' => 'Get a quote',
        'url' => '/quote',
        'open_new_tab' => 0,
        'icon' => null,
        'children' => [],
    ];
}

$hasTravelsNav = false;
foreach ($navLinks as $nl) {
    $u = strtolower(trim((string) ($nl['url'] ?? '')));
    if ($u === '/travels' || $u === 'travels' || $u === '/travels/') {
        $hasTravelsNav = true;
        break;
    }
}
if (!$hasTravelsNav) {
    $navLinks[] = [
        'id' => 0,
        'label' => 'Travels & Parcel',
        'url' => '/travels',
        'open_new_tab' => 0,
        'icon' => null,
        'children' => [],
    ];
}

$navLinks = array_values(array_filter($navLinks, static function (array $item): bool {
    return strcasecmp(trim((string) ($item['label'] ?? '')), 'Contact') !== 0;
}));

$navRank = static function (array $item): int {
    $label = strtolower((string) ($item['label'] ?? ''));
    $order = [
        'home' => 0,
        'flight' => 1,
        'visa' => 2,
        'finance' => 3,
        'insurance' => 4,
        'hotel' => 5,
        'news' => 6,
        'about' => 7,
        'vehicle' => 8,
        'travel' => 9,
        'parcel' => 9,
        'quote' => 10,
    ];
    foreach ($order as $key => $rank) {
        if (str_contains($label, $key)) {
            return $rank;
        }
    }

    return 40;
};
usort($navLinks, static function (array $a, array $b) use ($navRank): int {
    return $navRank($a) <=> $navRank($b);
});

if ($navCtas === []) {
    $navCtas = [
        [
            'label' => (string) ($settings['nav_apply_label'] ?? 'Apply Now'),
            'url' => (string) ($settings['nav_apply_url'] ?? '/#apply'),
            'open_new_tab' => 0,
            'icon' => null,
            'children' => [],
        ],
        [
            'label' => (string) ($settings['nav_contact_label'] ?? 'Contact'),
            'url' => (string) ($settings['nav_contact_url'] ?? '/contact'),
            'open_new_tab' => 0,
            'icon' => null,
            'children' => [],
        ],
    ];
}
?>
<a href="#main-content" class="visually-hidden-focusable skip-link">Skip to content</a>
<header class="topbar is-nav-compact">
  <div class="top-contact-bar">
    <div class="top-contact-inner">
      <div class="top-contact-left">
<<<<<<< HEAD
        <a class="top-contact-link" href="mailto:<?= e($settings['contact_email'] ?? 'info@apx.com') ?>" aria-label="Email us at <?= e($settings['contact_email'] ?? 'info@apx.com') ?>"><i class="bi bi-envelope" aria-hidden="true"></i><span><?= e($settings['contact_email'] ?? 'info@apx.com') ?></span></a>
        <a class="top-contact-link" href="tel:<?= e($settings['contact_phone'] ?? '+94770000000') ?>" aria-label="Call <?= e($settings['contact_phone_label'] ?? '+94 77 000 0000') ?>"><i class="bi bi-telephone" aria-hidden="true"></i><span><?= e($settings['contact_phone_label'] ?? '+94 77 000 0000') ?></span></a>
        <?php if ($waDigits !== ''): ?>
          <a class="top-contact-link top-contact-whatsapp" href="https://wa.me/<?= e($waDigits) ?>" target="_blank" rel="noopener" aria-label="Send via WhatsApp" title="Send via WhatsApp"><i class="bi bi-whatsapp"></i></a>
        <?php endif; ?>
=======
        <span class="top-contact-link"><i class="bi bi-geo-alt-fill" aria-hidden="true"></i> <?= e($settings['contact_address'] ?? 'Colombo, Sri Lanka') ?></span>
        <a class="top-contact-link" href="mailto:<?= e($settings['contact_email'] ?? 'info@apx.com') ?>" aria-label="Email"><i class="bi bi-envelope-fill" aria-hidden="true"></i> <?= e($settings['contact_email'] ?? 'info@apx.com') ?></a>
        <a class="top-contact-link" href="tel:<?= e($settings['contact_phone'] ?? '+94770000000') ?>" aria-label="Phone"><i class="bi bi-telephone-fill" aria-hidden="true"></i> <?= e($settings['contact_phone_label'] ?? '+94 77 000 0000') ?></a>
>>>>>>> 346b3a6 (f)
        <?php if ($clockEnabled): ?>
          <time class="live-clock" id="liveClock" datetime="" aria-live="polite">--:--:--</time>
        <?php endif; ?>
      </div>
      <div class="top-contact-right" aria-label="Social links">
        <div class="top-social-links">
          <?php foreach ($socialLinks as $soc): ?>
            <?php
              $slabel = (string) ($soc['label'] ?? '');
              $surl = (string) ($soc['url'] ?? '#');
<<<<<<< HEAD
              $sicon = (string) ($soc['icon'] ?? '');
              $biClass = apx_social_bi_class($slabel, $sicon);
            ?>
            <a class="top-social" href="<?= e(resolve_public_href($surl)) ?>" aria-label="<?= e($slabel) ?>" title="<?= e($slabel) ?>" rel="noopener"><i class="bi <?= e($biClass) ?>" aria-hidden="true"></i></a>
          <?php endforeach; ?>
          <a class="top-social" href="<?= e(base_url('/admin/login')) ?>" aria-label="Admin login" title="Admin login"><i class="bi bi-shield-lock" aria-hidden="true"></i></a>
=======
              $skey = strtolower($slabel);
              $sicon = 'bi-link-45deg';
              foreach (['facebook' => 'bi-facebook', 'instagram' => 'bi-instagram', 'youtube' => 'bi-youtube', 'tiktok' => 'bi-tiktok', 'linkedin' => 'bi-linkedin', 'whatsapp' => 'bi-whatsapp'] as $name => $icon) {
                  if (str_contains($skey, $name)) {
                      $sicon = $icon;
                      $skey = $name;
                      break;
                  }
              }
            ?>
            <a class="top-social is-<?= e($skey) ?>" href="<?= e(resolve_public_href($surl)) ?>" aria-label="<?= e($slabel) ?>" title="<?= e($slabel) ?>" rel="noopener"><i class="bi <?= e($sicon) ?>" aria-hidden="true"></i></a>
          <?php endforeach; ?>
>>>>>>> 346b3a6 (f)
          <?php if ($themeEnabled && $themeSwitcherEnabled): ?>
          <button type="button" class="top-social theme-toggle" id="themeToggle" data-apx-theme="light" aria-label="Toggle theme" title="Theme">
            <i class="bi bi-moon-stars-fill" aria-hidden="true"></i>
          </button>
          <?php endif; ?>
        </div>
      </div>
    </div>
  </div>

  <div class="navbar-shell">
<<<<<<< HEAD
      <a class="brand" href="<?= e(base_url('/')) ?>" aria-label="Home">
        <img class="brand-logo" src="<?= e(base_url(ltrim($logoPath, '/'))) ?>" alt="<?= e($settings['site_name'] ?? 'APX') ?> logo" width="160" height="58" loading="eager" decoding="async" />
=======
      <a class="brand" href="<?= e(base_url('/')) ?>" aria-label="<?= e($settings['site_name'] ?? 'APX') ?> home">
        <span class="brand-mark">
          <span class="brand-name">APX</span>
          <svg class="brand-plane" viewBox="0 0 64 40" aria-hidden="true">
            <path fill="currentColor" d="M62 16.2c1.2.3 2 1.3 1.7 2.5l-2.2 8.2c-.3 1.1-1.4 1.8-2.6 1.6L42 26.2l-7.2 11.2c-.5.8-1.4 1.2-2.3 1.1l-5.2-.6c-1.1-.1-1.9-1.1-1.8-2.2l1.6-12.4-12.6 1.4-4.6 5.4c-.5.6-1.2.9-2 .9H4.2c-1 0-1.7-.9-1.5-1.9l2.2-8.4L2.7 12.3c-.2-1 .5-1.9 1.5-1.9h3.7c.8 0 1.5.3 2 .9l4.6 5.4 12.6 1.4-1.6-12.4c-.1-1.1.7-2.1 1.8-2.2l5.2-.6c.9-.1 1.8.3 2.3 1.1L42 13.2l16.9 2.3c.7.1 1.3.4 1.8.7z"/>
          </svg>
        </span>
        <span class="brand-kicker">Travel Agency</span>
>>>>>>> 346b3a6 (f)
      </a>

      <div id="navbar-menu" class="navbar-menu navbar-collapse">
        <nav class="primary-nav" aria-label="Primary">
        <ul class="primary-links navbar-nav mb-0 align-items-lg-center flex-column flex-lg-row">
          <?php foreach ($navLinks as $navIndex => $item): ?>
            <?php
              $children = $item['children'] ?? [];
              $hasChildren = is_array($children) && $children !== [];
              $href = resolve_public_href((string) ($item['url'] ?? '/'));
              $target = (int) ($item['open_new_tab'] ?? 0) === 1 ? ' target="_blank" rel="noopener"' : '';
              $branchOn = apx_nav_branch_active($item, $navCurrentKey);
              $selfActive = \App\Models\NavItem::itemNavKey($item) === $navCurrentKey;
            ?>
            <?php if ($hasChildren): ?>
              <li class="nav-item dropdown">
                <?php $navDdId = ((int) ($item['id'] ?? 0) > 0) ? (int) ($item['id'] ?? 0) : ($navIndex + 1); ?>
                <a class="nav-link dropdown-toggle<?= $branchOn ? ' is-active' : '' ?>" href="#" role="button" data-bs-toggle="dropdown" data-bs-auto-close="outside" aria-expanded="false" id="nav-dd-<?= $navDdId ?>">
                  <?= apx_nav_icon_html(isset($item['icon']) ? (string) $item['icon'] : null, (string) ($item['label'] ?? '')) ?><?= e((string) ($item['label'] ?? '')) ?>
                </a>
                <ul class="dropdown-menu dropdown-menu-end shadow" aria-labelledby="nav-dd-<?= $navDdId ?>">
                  <?php foreach ($children as $child): ?>
                    <?php
                      $chref = resolve_public_href((string) ($child['url'] ?? '/'));
                      $ctarget = (int) ($child['open_new_tab'] ?? 0) === 1 ? ' target="_blank" rel="noopener"' : '';
                      $cactive = \App\Models\NavItem::itemNavKey($child) === $navCurrentKey;
                    ?>
                    <li>
                      <a class="dropdown-item<?= $cactive ? ' active' : '' ?>" data-nav href="<?= e($chref) ?>"<?= $ctarget ?><?php if ($cactive): ?> aria-current="page"<?php endif; ?>><?= apx_nav_icon_html(isset($child['icon']) ? (string) $child['icon'] : null, (string) ($child['label'] ?? '')) ?><?= e((string) ($child['label'] ?? '')) ?></a>
                    </li>
                  <?php endforeach; ?>
                </ul>
              </li>
            <?php else: ?>
              <li class="nav-item">
                <a class="nav-link<?= $selfActive ? ' is-active' : '' ?>" data-nav href="<?= e($href) ?>"<?= $target ?><?php if ($selfActive): ?> aria-current="page"<?php endif; ?>><?= apx_nav_icon_html(isset($item['icon']) ? (string) $item['icon'] : null, (string) ($item['label'] ?? '')) ?><?= e((string) ($item['label'] ?? '')) ?></a>
              </li>
            <?php endif; ?>
          <?php endforeach; ?>
        </ul>
        </nav>

        <div class="nav-cta flex-shrink-0" role="group" aria-label="Primary actions">
          <?php foreach ($navCtas as $i => $cta): ?>
            <?php
              $cu = resolve_public_href((string) ($cta['url'] ?? '/'));
              $ct = (int) ($cta['open_new_tab'] ?? 0) === 1 ? ' target="_blank" rel="noopener"' : '';
              $btnClass = ($i % 2 === 0) ? 'btn btn-cta' : 'btn btn-cta-outline';
            ?>
            <a class="<?= e($btnClass) ?>" href="<?= e($cu) ?>"<?= $ct ?>><?= apx_nav_icon_html(isset($cta['icon']) ? (string) $cta['icon'] : null, (string) ($cta['label'] ?? '')) ?><?= e((string) ($cta['label'] ?? '')) ?></a>
          <?php endforeach; ?>
        </div>
      </div>
      <button class="hamb" type="button" aria-expanded="false" aria-controls="navbar-menu" aria-label="Open menu"><i class="bi bi-list" aria-hidden="true"></i></button>
    </div>
</header>
