<?php

declare(strict_types=1);

$settings = $settings ?? [];
$socialLinks = $socialLinks ?? \App\Services\SiteConfig::socialLinks();
$footerLinksByGroup = $footerLinksByGroup ?? [];
$footerGallery = $footerGallery ?? [];
<<<<<<< HEAD
$logoPath = (string) ($settings['site_logo_path'] ?? '/images/logo.png');
=======

$preferredFooterGroups = ['Discover', 'Quick Links'];
$orderedFooterGroups = [];
foreach ($preferredFooterGroups as $groupName) {
    if (isset($footerLinksByGroup[$groupName])) {
        $orderedFooterGroups[$groupName] = $footerLinksByGroup[$groupName];
    }
}
foreach ($footerLinksByGroup as $groupName => $links) {
    if (!isset($orderedFooterGroups[$groupName])) {
        $orderedFooterGroups[$groupName] = $links;
    }
}
$footerLinksByGroup = $orderedFooterGroups;

$hasVehicleLink = false;
foreach ($footerLinksByGroup as $links) {
    foreach ($links as $ln) {
        $label = strtolower((string) ($ln['label'] ?? ''));
        $url = strtolower((string) ($ln['url'] ?? ''));
        if (str_contains($label, 'vehicle') || str_contains($url, 'vehicle')) {
            $hasVehicleLink = true;
        }
    }
}
if (!$hasVehicleLink) {
    $footerLinksByGroup['Quick Links'][] = [
        'label' => 'Vehicle Booking',
        'url' => '/vehicle-booking',
    ];
}
$hasTravelsLink = false;
foreach ($footerLinksByGroup as $links) {
    foreach ($links as $ln) {
        $url = strtolower((string) ($ln['url'] ?? ''));
        if (str_contains($url, '/travels')) {
            $hasTravelsLink = true;
        }
    }
}
if (!$hasTravelsLink) {
    $footerLinksByGroup['Quick Links'][] = [
        'label' => 'Travels & Parcel',
        'url' => '/travels',
    ];
}

$brandName = trim((string) ($settings['site_name'] ?? 'APX'));
$brandWord = 'APX';
if (preg_match('/[A-Za-z0-9]+/', $brandName, $brandMatch) === 1) {
    $brandWord = strtoupper($brandMatch[0]);
}

$tagline = trim((string) ($settings['footer_tagline'] ?? ''));
if ($tagline === '' || $tagline === 'Your joyful journey is in our care') {
    $tagline = 'Your joyful journey is in our care. Reliable travel solutions for a brighter tomorrow.';
}
$taglineLines = preg_split('/(?<=\.)\s+/', $tagline) ?: [$tagline];

if (!function_exists('apx_footer_social_icon')) {
    function apx_footer_social_icon(string $icon, string $label): string
    {
        $raw = strtolower(trim($icon));
        $key = $raw !== '' ? $raw : strtolower(trim($label));
        if (str_starts_with($raw, 'bi ')) {
            return '<i class="' . e($raw) . '" aria-hidden="true"></i>';
        }
        if (str_starts_with($raw, 'bi-')) {
            return '<i class="bi ' . e($raw) . '" aria-hidden="true"></i>';
        }
        $map = [
            'facebook' => 'bi-facebook',
            'instagram' => 'bi-instagram',
            'youtube' => 'bi-youtube',
            'tiktok' => 'bi-tiktok',
            'twitter' => 'bi-twitter-x',
            'x' => 'bi-twitter-x',
            'linkedin' => 'bi-linkedin',
            'whatsapp' => 'bi-whatsapp',
        ];
        foreach ($map as $name => $class) {
            if ($key === $name || str_contains($key, $name)) {
                return '<i class="bi ' . $class . '" aria-hidden="true"></i>';
            }
        }
        $hint = mb_substr(trim($label), 0, 1);

        return e($hint !== '' ? $hint : '·');
    }
}

if (!function_exists('apx_footer_social_key')) {
    function apx_footer_social_key(string $icon, string $label): string
    {
        $raw = strtolower(trim($icon . ' ' . $label));
        foreach (['facebook', 'instagram', 'youtube', 'tiktok', 'linkedin', 'whatsapp', 'twitter'] as $name) {
            if (str_contains($raw, $name)) {
                return $name;
            }
        }

        return 'generic';
    }
}

if (!function_exists('apx_footer_link_icon')) {
    function apx_footer_link_icon(string $label, string $url): string
    {
        $key = strtolower($label . ' ' . $url);
        $map = [
            'about' => 'bi-house',
            'contact' => 'bi-telephone',
            'destination' => 'bi-globe2',
            'blog' => 'bi-journal-text',
            'news' => 'bi-journal-text',
            'flight' => 'bi-airplane',
            'visa' => 'bi-person-vcard',
            'insurance' => 'bi-shield-check',
            'hotel' => 'bi-building',
            'vehicle' => 'bi-car-front',
        ];
        foreach ($map as $name => $class) {
            if (str_contains($key, $name)) {
                return $class;
            }
        }

        return 'bi-link-45deg';
    }
}
>>>>>>> 346b3a6 (f)
?>
<footer class="site-footer">
  <div class="footer-inner">
    <div class="footer-top-contact" aria-label="Footer contact">
      <div class="footer-contact-pill">
<<<<<<< HEAD
        <div class="footer-contact-item"><i class="bi bi-geo-alt-fill" aria-hidden="true"></i><span><?= e($settings['contact_address'] ?? 'Colombo, Sri Lanka') ?></span></div>
        <div class="footer-contact-item"><i class="bi bi-envelope-fill" aria-hidden="true"></i><span><?= e($settings['contact_email'] ?? 'info@apx.com') ?></span></div>
        <div class="footer-contact-item"><i class="bi bi-telephone-fill" aria-hidden="true"></i><span><?= e($settings['contact_phone_label'] ?? '+94 77 000 0000') ?></span></div>
      </div>
    </div>

    <div class="container px-0">
      <div class="row g-4">
        <div class="col-12 col-lg-4 footer-col">
        <img class="footer-logo" src="<?= e(base_url(ltrim($logoPath, '/'))) ?>" alt="<?= e($settings['site_name'] ?? 'APX') ?> logo" width="160" height="55" loading="lazy" decoding="async" />
        <p class="footer-tagline"><?= e($settings['footer_tagline'] ?? 'Your joyful journey is in our care') ?></p>
=======
        <div class="footer-contact-item">
          <span class="footer-contact-icon" aria-hidden="true"><i class="bi bi-geo-alt-fill"></i></span>
          <span class="footer-contact-copy">
            <strong><?= e($settings['contact_address'] ?? 'Colombo, Sri Lanka') ?></strong>
            <small>Our Location</small>
          </span>
        </div>
        <div class="footer-contact-item">
          <span class="footer-contact-icon" aria-hidden="true"><i class="bi bi-envelope-fill"></i></span>
          <span class="footer-contact-copy">
            <strong><?= e($settings['contact_email'] ?? 'info@apx.com') ?></strong>
            <small>Send us an email</small>
          </span>
        </div>
        <div class="footer-contact-item">
          <span class="footer-contact-icon" aria-hidden="true"><i class="bi bi-telephone-fill"></i></span>
          <span class="footer-contact-copy">
            <strong><?= e($settings['contact_phone_label'] ?? '+94 77 000 0000') ?></strong>
            <small>Call us anytime</small>
          </span>
        </div>
      </div>
    </div>

    <div class="footer-grid">
      <div class="footer-col footer-brand">
        <a class="footer-logo-card" href="<?= e(base_url('/')) ?>" aria-label="<?= e($brandName) ?> home">
          <span class="footer-logo-mark">
            <span class="footer-logo-name"><?= e($brandWord) ?></span>
            <svg class="footer-logo-plane" viewBox="0 0 64 40" aria-hidden="true">
              <path fill="currentColor" d="M62 16.2c1.2.3 2 1.3 1.7 2.5l-2.2 8.2c-.3 1.1-1.4 1.8-2.6 1.6L42 26.2l-7.2 11.2c-.5.8-1.4 1.2-2.3 1.1l-5.2-.6c-1.1-.1-1.9-1.1-1.8-2.2l1.6-12.4-12.6 1.4-4.6 5.4c-.5.6-1.2.9-2 .9H4.2c-1 0-1.7-.9-1.5-1.9l2.2-8.4L2.7 12.3c-.2-1 .5-1.9 1.5-1.9h3.7c.8 0 1.5.3 2 .9l4.6 5.4 12.6 1.4-1.6-12.4c-.1-1.1.7-2.1 1.8-2.2l5.2-.6c.9-.1 1.8.3 2.3 1.1L42 13.2l16.9 2.3c.7.1 1.3.4 1.8.7z"/>
            </svg>
          </span>
          <span class="footer-logo-kicker">Travel Agency</span>
        </a>
        <p class="footer-tagline">
          <?php foreach ($taglineLines as $index => $line): ?>
            <?php if ($index > 0): ?><br><?php endif; ?>
            <?= e(trim((string) $line)) ?>
          <?php endforeach; ?>
        </p>
>>>>>>> 346b3a6 (f)
        <div class="footer-social" aria-label="Social links">
          <?php foreach ($socialLinks as $soc): ?>
            <?php
              $slabel = (string) ($soc['label'] ?? '');
              $surl = (string) ($soc['url'] ?? '#');
<<<<<<< HEAD
              $sicon = (string) ($soc['icon'] ?? '');
              $biClass = apx_social_bi_class($slabel, $sicon);
            ?>
            <a href="<?= e(resolve_public_href($surl)) ?>" aria-label="<?= e($slabel) ?>" rel="noopener" title="<?= e($slabel) ?>"><i class="bi <?= e($biClass) ?>" aria-hidden="true"></i></a>
=======
              $skey = apx_footer_social_key((string) ($soc['icon'] ?? ''), $slabel);
            ?>
            <a class="is-<?= e($skey) ?>" href="<?= e(resolve_public_href($surl)) ?>" aria-label="<?= e($slabel) ?>" rel="noopener"><?= apx_footer_social_icon((string) ($soc['icon'] ?? ''), $slabel) ?></a>
>>>>>>> 346b3a6 (f)
          <?php endforeach; ?>
        </div>
      </div>

      <?php foreach ($footerLinksByGroup as $groupName => $links): ?>
      <div class="footer-col">
        <h4><?= e((string) $groupName) ?></h4>
        <ul>
          <?php foreach ($links as $ln): ?>
            <?php
              $linkLabel = (string) ($ln['label'] ?? '');
              $linkUrl = (string) ($ln['url'] ?? '#');
              if (strcasecmp($linkLabel, 'Blog') === 0) {
                  $linkLabel = 'Blog / News';
              }
              $linkIcon = apx_footer_link_icon($linkLabel, $linkUrl);
            ?>
            <li>
              <a class="footer-link-row" href="<?= e(resolve_public_href($linkUrl)) ?>">
                <i class="bi <?= e($linkIcon) ?> footer-link-ico" aria-hidden="true"></i>
                <span><?= e($linkLabel) ?></span>
                <i class="bi bi-chevron-right footer-link-chevron" aria-hidden="true"></i>
              </a>
            </li>
          <?php endforeach; ?>
        </ul>
      </div>
      <?php endforeach; ?>

      <div class="footer-col footer-gallery-col">
        <h4>Gallery</h4>
        <div class="footer-gallery" aria-label="Gallery">
          <?php foreach ($footerGallery as $g): ?>
            <?php
              $gp = (string) ($g['image_path'] ?? '');
              if ($gp === '') {
                  continue;
              }
              $gAlt = trim((string) ($g['alt_text'] ?? ''));
              $gLabel = $gAlt !== '' ? $gAlt : 'Gallery image';
            ?>
          <div class="footer-thumb-wrap">
            <a class="footer-thumb js-lightbox" href="<?= e(base_url(ltrim($gp, '/'))) ?>" aria-label="<?= e($gLabel) ?>">
              <img src="<?= e(base_url(ltrim($gp, '/'))) ?>" alt="<?= e($gAlt) ?>" loading="lazy" decoding="async" />
            </a>
            <?php if ($gAlt !== ''): ?>
              <span class="footer-thumb-caption"><?= e($gAlt) ?></span>
            <?php endif; ?>
          </div>
          <?php endforeach; ?>
          <?php if ($footerGallery === []): ?>
            <p class="footer-gallery-empty">Gallery images are managed in Admin → Footer gallery.</p>
          <?php endif; ?>
        </div>
      </div>
    </div>

    <div class="footer-bottom">
      <div class="footer-copy">© <?= e((string) date('Y')) ?> <?= e($settings['site_name'] ?? 'APX') ?>. All Rights Reserved</div>
      <nav class="footer-legal" aria-label="Footer">
        <a href="<?= e(base_url('/')) ?>">Home</a>
<<<<<<< HEAD
        <span class="footer-divider" aria-hidden="true">|</span>
        <a href="<?= e(base_url('/contact')) ?>">Contact</a>
        <span class="footer-divider" aria-hidden="true">|</span>
=======
        <a href="<?= e(base_url('/contact')) ?>">Contact</a>
>>>>>>> 346b3a6 (f)
        <a href="<?= e(base_url('/admin/login')) ?>">Admin login</a>
      </nav>
    </div>
  </div>
</footer>
