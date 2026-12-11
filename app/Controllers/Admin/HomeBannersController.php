<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Csrf;
use App\Core\Request;
use App\Models\HomeBanner;
use App\Services\BannerImageSet;

final class HomeBannersController extends AdminBaseController
{
    public function htmlAlias(): void
    {
        $this->redirect('/admin/banners');
    }

    public function index(): void
    {
        $this->requireAuth();

        $flashSuccess = $_SESSION['flash_success'] ?? null;
        $flashError = $_SESSION['flash_error'] ?? null;
        $flashWarning = $_SESSION['flash_banner_crop_warning'] ?? null;
        unset($_SESSION['flash_success'], $_SESSION['flash_error'], $_SESSION['flash_banner_crop_warning']);

        $schemaReady = true;
        try {
            $items = HomeBanner::allOrdered();
        } catch (\Throwable) {
            $items = [];
            $schemaReady = false;
        }

        $maxOrder = 0;
        foreach ($items as $row) {
            $maxOrder = max($maxOrder, (int) ($row['order_index'] ?? 0));
        }

        view('admin.home_banners', [
            'title' => 'APX Admin - Home banners',
            'pageKey' => 'banners',
            'pageTitle' => 'Home banners',
            'crumb' => 'APX / Home banners',
            'items' => $items,
            'schemaReady' => $schemaReady,
            'flashSuccess' => $flashSuccess,
            'flashError' => $flashError,
            'flashWarning' => $flashWarning,
            'nextOrderIndex' => $maxOrder + 1,
        ]);
    }

    public function store(): void
    {
        $this->requireAuth();
        if (!Csrf::verify((string) Request::post('_token', ''))) {
            http_response_code(419);
            echo 'CSRF token mismatch';

            return;
        }

        $upload = $this->handleBannerUpload('banner_image');
        $mobileUpload = $this->handleBannerUpload('banner_mobile_image');
        if ($upload === false || $mobileUpload === false) {
            $_SESSION['flash_error'] = 'Image upload failed (invalid type or size; max 5 MB).';

            $this->redirect('/admin/banners');

            return;
        }

        $data = $this->sanitizeBannerPost();
        if ($upload !== null) {
            $data['image_path'] = $upload;
        }
        if ($mobileUpload !== null) {
            $data['mobile_image_path'] = $mobileUpload;
        }
        $this->attachVariants($data, null, $upload !== null);

        try {
            HomeBanner::create($data);
            $_SESSION['flash_success'] = 'Banner created.';
        } catch (\Throwable) {
            $_SESSION['flash_error'] = 'Could not save banner. Run database migrations if the table is missing.';
        }

        $this->redirect('/admin/banners');
    }

    public function update(): void
    {
        $this->requireAuth();
        if (!Csrf::verify((string) Request::post('_token', ''))) {
            http_response_code(419);
            echo 'CSRF token mismatch';

            return;
        }

        $id = (int) Request::post('id', 0);
        if ($id < 1) {
            $this->redirect('/admin/banners');

            return;
        }

        $existing = HomeBanner::findById($id);
        if ($existing === null) {
            $_SESSION['flash_error'] = 'Banner not found.';
            $this->redirect('/admin/banners');

            return;
        }

        $clearImage = (int) Request::post('clear_image', 0) === 1;
        $clearMobile = (int) Request::post('clear_mobile_image', 0) === 1;
        $upload = $this->handleBannerUpload('banner_image');
        $mobileUpload = $this->handleBannerUpload('banner_mobile_image');
        if ($upload === false || $mobileUpload === false) {
            $_SESSION['flash_error'] = 'Image upload failed (invalid type or size; max 5 MB).';

            $this->redirect('/admin/banners');

            return;
        }

        $data = $this->sanitizeBannerPost();
        if ($clearImage) {
            $this->deletePublicFileIfManaged((string) ($existing['image_path'] ?? ''));
            $data['image_path'] = null;
        } elseif ($upload !== null) {
            $this->deletePublicFileIfManaged((string) ($existing['image_path'] ?? ''));
            $data['image_path'] = $upload;
        } else {
            $data['image_path'] = (string) ($existing['image_path'] ?? '');
        }
        if ($clearMobile) {
            $this->deletePublicFileIfManaged((string) ($existing['mobile_image_path'] ?? ''));
            $data['mobile_image_path'] = null;
        } elseif ($mobileUpload !== null) {
            $this->deletePublicFileIfManaged((string) ($existing['mobile_image_path'] ?? ''));
            $data['mobile_image_path'] = $mobileUpload;
        } else {
            $data['mobile_image_path'] = (string) ($existing['mobile_image_path'] ?? '');
        }
        $this->attachVariants($data, $existing, $clearImage || $upload !== null);

        try {
            HomeBanner::update($id, $data);
            $_SESSION['flash_success'] = 'Banner updated.';
        } catch (\Throwable) {
            $_SESSION['flash_error'] = 'Could not update banner.';
        }

        $this->redirect('/admin/banners');
    }

    public function destroy(): void
    {
        $this->requireAuth();
        if (!Csrf::verify((string) Request::post('_token', ''))) {
            http_response_code(419);
            echo 'CSRF token mismatch';

            return;
        }

        $id = (int) Request::post('id', 0);
        if ($id < 1) {
            $this->redirect('/admin/banners');

            return;
        }

        $existing = HomeBanner::findById($id);
        if ($existing !== null) {
            $this->deletePublicFileIfManaged((string) ($existing['image_path'] ?? ''));
            $this->deletePublicFileIfManaged((string) ($existing['mobile_image_path'] ?? ''));
            $this->deleteVariantFiles($existing);
            try {
                HomeBanner::deleteById($id);
                $_SESSION['flash_success'] = 'Banner deleted.';
            } catch (\Throwable) {
                $_SESSION['flash_error'] = 'Could not delete banner.';
            }
        }

        $this->redirect('/admin/banners');
    }

    /** @return array<string, mixed> */
    private function sanitizeBannerPost(): array
    {
        return [
            'title' => mb_substr(trim((string) Request::post('title', '')), 0, 220),
            'subtitle' => mb_substr(trim((string) Request::post('subtitle', '')), 0, 500),
            'show_image' => (int) Request::post('show_image', 0) === 1 ? 1 : 0,
            'link_url' => $this->safeBannerLink((string) Request::post('link_url', '')),
            'show_hero_content' => (int) Request::post('show_hero_content', 0) === 1 ? 1 : 0,
            'image_position' => HomeBanner::position(Request::post('image_position', 'cover')),
            'button1_text' => mb_substr(trim((string) Request::post('button1_text', '')), 0, 120),
            'button1_link' => mb_substr(trim((string) Request::post('button1_link', '')), 0, 500),
            'button2_text' => mb_substr(trim((string) Request::post('button2_text', '')), 0, 120),
            'button2_link' => mb_substr(trim((string) Request::post('button2_link', '')), 0, 500),
            'order_index' => (int) Request::post('order_index', 0),
            'is_active' => (int) Request::post('is_active', 1),
        ];
    }

    /**
     * @return null|string|false null = no file; string = path; false = error
     */
    private function safeBannerLink(string $value): string
    {
        $value = mb_substr(trim($value), 0, 500);
        if ($value === '' || preg_match('#^(javascript|data|vbscript):#i', $value) === 1) {
            return '';
        }

        return $value;
    }

    /**
     * @return null|string|false null = no file; string = path; false = error
     */
    private function handleBannerUpload(string $field = 'banner_image')
    {
        if (!isset($_FILES[$field]) || !is_array($_FILES[$field])) {
            return null;
        }
        $f = $_FILES[$field];
        if (($f['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
            return null;
        }
        if (($f['error'] ?? 0) !== UPLOAD_ERR_OK || !isset($f['tmp_name']) || !is_uploaded_file($f['tmp_name'])) {
            return false;
        }
        if (($f['size'] ?? 0) > \App\Services\BannerImageSet::MAX_UPLOAD_BYTES) {
            return false;
        }

        $mime = 'application/octet-stream';
        if (function_exists('finfo_open')) {
            $fi = finfo_open(FILEINFO_MIME_TYPE);
            if ($fi !== false) {
                $mime = (string) finfo_file($fi, $f['tmp_name']);
                finfo_close($fi);
            }
        }

        $map = [
            'image/jpeg' => 'jpg',
            'image/png' => 'png',
            'image/webp' => 'webp',
            'image/gif' => 'gif',
        ];
        if (!isset($map[$mime])) {
            return false;
        }

        $dir = dirname(__DIR__, 3) . '/public/uploads/banners';
        if (!is_dir($dir)) {
            @mkdir($dir, 0755, true);
        }

        $name = 'banner-' . gmdate('YmdHis') . '-' . bin2hex(random_bytes(4)) . '.' . $map[$mime];
        $dest = $dir . DIRECTORY_SEPARATOR . $name;
        if (!@move_uploaded_file($f['tmp_name'], $dest)) {
            return false;
        }

        return '/uploads/banners/' . $name;
    }

    /** @param array<string, mixed> $data @param array<string, mixed>|null $existing */
    private function attachVariants(array &$data, ?array $existing, bool $imageChanged): void
    {
        $path = trim((string) ($data['image_path'] ?? ''));
        $position = (string) ($data['image_position'] ?? 'cover');
        $positionChanged = $existing !== null && HomeBanner::position($existing['image_position'] ?? 'cover') !== $position;
        if ($path === '' || !str_starts_with($path, '/uploads/banners/')) {
            if ($existing !== null) {
                $this->deleteVariantFiles($existing);
            }
            $data['desktop_image_path'] = null;
            $data['tablet_image_path'] = null;
            $data['responsive_mobile_path'] = null;

            return;
        }
        if (!$imageChanged && !$positionChanged && trim((string) ($existing['desktop_image_path'] ?? '')) !== '') {
            $data['desktop_image_path'] = (string) ($existing['desktop_image_path'] ?? '');
            $data['tablet_image_path'] = (string) ($existing['tablet_image_path'] ?? '');
            $data['responsive_mobile_path'] = (string) ($existing['responsive_mobile_path'] ?? '');

            return;
        }
        if ($existing !== null && ($imageChanged || $positionChanged)) {
            $this->deleteVariantFiles($existing);
        }
        $full = dirname(__DIR__, 3) . '/public' . str_replace('/', DIRECTORY_SEPARATOR, $path);
        $set = BannerImageSet::generate($full, $position);
        $data['desktop_image_path'] = $set['desktop'] ?? null;
        $data['tablet_image_path'] = $set['tablet'] ?? null;
        $data['responsive_mobile_path'] = $set['mobile'] ?? null;
        $warn = is_array($set) ? trim((string) ($set['warning'] ?? '')) : '';
        if ($warn !== '') {
            // Informational (CONTAIN letterbox), not a crop failure.
            $_SESSION['flash_banner_crop_warning'] = $warn;
        }
    }

    /** @param array<string, mixed> $row */
    private function deleteVariantFiles(array $row): void
    {
        foreach (['desktop_image_path', 'tablet_image_path', 'responsive_mobile_path'] as $key) {
            $this->deletePublicFileIfManaged((string) ($row[$key] ?? ''));
        }
    }

    private function deletePublicFileIfManaged(string $webPath): void
    {
        $webPath = trim($webPath);
        if ($webPath === '' || !str_starts_with($webPath, '/uploads/banners/')) {
            return;
        }
        $full = dirname(__DIR__, 3) . '/public' . str_replace('/', DIRECTORY_SEPARATOR, $webPath);
        if (is_file($full)) {
            @unlink($full);
        }
    }
}
