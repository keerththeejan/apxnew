<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Csrf;
use App\Core\Request;
use App\Models\ActivityLog;
use App\Models\Driver;
use App\Models\Setting;
use App\Services\DriverImageUploader;
use PDOException;

final class DriversController extends AdminBaseController
{
    public function htmlAlias(): void
    {
        $this->redirect('/admin/drivers');
    }

    public function index(): void
    {
        $this->requireAuth();

        $q = trim((string) Request::get('q', ''));
        $status = trim((string) Request::get('status', ''));
        $active = trim((string) Request::get('active', ''));
        if (!in_array($status, ['', 'available', 'busy', 'offline'], true)) {
            $status = '';
        }
        if ($active !== '1' && $active !== '0') {
            $active = '';
        }
        $page = (int) Request::get('page', 1);
        $result = Driver::paginate($q, $status, $page, 15, $active);

        $s = Setting::allKeyed();
        $siteName = (string) ($s['site_name'] ?? 'APX');
        $flashSuccess = $_SESSION['flash_success'] ?? null;
        $flashError = $_SESSION['flash_error'] ?? null;
        unset($_SESSION['flash_success'], $_SESSION['flash_error']);

        view('admin.drivers', [
            'title' => 'APX Admin - Drivers',
            'pageKey' => 'drivers',
            'pageTitle' => 'Drivers',
            'crumb' => $siteName . ' / Drivers',
            'q' => $q,
            'status' => $status,
            'active' => $active,
            'items' => $result['rows'],
            'total' => $result['total'],
            'page' => $result['page'],
            'pageCount' => $result['pageCount'],
            'flashSuccess' => $flashSuccess,
            'flashError' => $flashError,
            'schemaReady' => Driver::schemaReady(),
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
        $data = $this->payload();
        $error = $this->validate($data);
        if ($error !== null) {
            $_SESSION['flash_error'] = $error;
            $this->redirect('/admin/drivers');

            return;
        }
        $image = $this->resolveImage('');
        if ($image['error'] !== null) {
            $_SESSION['flash_error'] = $image['error'];
            $this->redirect('/admin/drivers');

            return;
        }
        $data['profile_image_path'] = $image['path'];
        try {
            $id = Driver::create($data);
            ActivityLog::record(isset($_SESSION['admin_id']) ? (int) $_SESSION['admin_id'] : null, 'driver.create', 'driver', $id, null);
            $_SESSION['flash_success'] = 'Driver created.';
        } catch (PDOException $e) {
            if ($image['uploaded'] !== null) {
                DriverImageUploader::deleteFile($image['uploaded']);
            }
            $_SESSION['flash_error'] = $this->saveError($e, 'Failed to create driver.');
        }
        $this->redirect('/admin/drivers');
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
            $_SESSION['flash_error'] = 'Invalid driver.';
            $this->redirect('/admin/drivers');

            return;
        }
        $existing = Driver::findById($id);
        if ($existing === null) {
            $_SESSION['flash_error'] = 'Driver not found.';
            $this->redirect('/admin/drivers');

            return;
        }
        $data = $this->payload($existing);
        $error = $this->validate($data);
        if ($error !== null) {
            $_SESSION['flash_error'] = $error;
            $this->redirect('/admin/drivers');

            return;
        }
        $previousImage = trim((string) ($existing['profile_image_path'] ?? ''));
        $image = $this->resolveImage($previousImage);
        if ($image['error'] !== null) {
            $_SESSION['flash_error'] = $image['error'];
            $this->redirect('/admin/drivers');

            return;
        }
        $data['profile_image_path'] = $image['path'];
        try {
            Driver::update($id, $data);
            if ($previousImage !== $image['path']) {
                DriverImageUploader::deleteIfUnreferenced($previousImage);
            }
            ActivityLog::record(isset($_SESSION['admin_id']) ? (int) $_SESSION['admin_id'] : null, 'driver.update', 'driver', $id, null);
            $_SESSION['flash_success'] = 'Driver updated.';
        } catch (PDOException $e) {
            if ($image['uploaded'] !== null) {
                DriverImageUploader::deleteFile($image['uploaded']);
            }
            $_SESSION['flash_error'] = $this->saveError($e, 'Failed to update driver.');
        }
        $this->redirect('/admin/drivers');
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
            $_SESSION['flash_error'] = 'Invalid driver.';
            $this->redirect('/admin/drivers');

            return;
        }
        $existing = Driver::findById($id);
        if ($existing === null) {
            $_SESSION['flash_error'] = 'Driver not found.';
            $this->redirect('/admin/drivers');

            return;
        }
        try {
            if (Driver::bookingCount($id) > 0) {
                $_SESSION['flash_error'] = 'This driver is linked to a vehicle booking, so the record was kept.';
                $this->redirect('/admin/drivers');

                return;
            }
        } catch (\Throwable $e) {
            $_SESSION['flash_error'] = 'The driver could not be checked against bookings.';
            $this->redirect('/admin/drivers');

            return;
        }
        $previousImage = trim((string) ($existing['profile_image_path'] ?? ''));
        Driver::delete($id);
        DriverImageUploader::deleteIfUnreferenced($previousImage);
        ActivityLog::record(isset($_SESSION['admin_id']) ? (int) $_SESSION['admin_id'] : null, 'driver.delete', 'driver', $id, null);
        $_SESSION['flash_success'] = 'Driver deleted.';
        $this->redirect('/admin/drivers');
    }

    /** @param array<string,mixed>|null $existing
     * @return array<string,mixed> */
    private function payload(?array $existing = null): array
    {
        $branch = array_key_exists('branch_id', $_POST)
            ? (int) Request::post('branch_id', 0)
            : (int) ($existing['branch_id'] ?? 1);
        $vehicle = array_key_exists('vehicle_id', $_POST)
            ? (int) Request::post('vehicle_id', 0)
            : (int) ($existing['vehicle_id'] ?? 0);

        return [
            'name' => trim((string) Request::post('name', '')),
            'phone' => trim((string) Request::post('phone', '')),
            'email' => trim((string) Request::post('email', '')),
            'license_number' => trim((string) Request::post('license_number', '')),
            'status' => trim((string) Request::post('status', 'available')),
            'vehicle_id' => $vehicle,
            'branch_id' => $branch,
            'is_active' => (int) Request::post('is_active', 1) === 1 ? 1 : 0,
        ];
    }

    /** @param array<string,mixed> $data */
    private function validate(array $data): ?string
    {
        if ($data['name'] === '' || $data['phone'] === '' || $data['license_number'] === '') {
            return 'Name, phone, and license are required.';
        }
        if (mb_strlen((string) $data['name']) > 180) {
            return 'Name must be 180 characters or fewer.';
        }
        if (mb_strlen((string) $data['phone']) > 40) {
            return 'Phone must be 40 characters or fewer.';
        }
        if (mb_strlen((string) $data['license_number']) > 120) {
            return 'License number must be 120 characters or fewer.';
        }
        $email = (string) $data['email'];
        if ($email !== '' && (!filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($email) > 190)) {
            return 'Enter a valid email address.';
        }
        if (!in_array((string) $data['status'], ['available', 'busy', 'offline'], true)) {
            return 'Choose a valid availability status.';
        }

        return null;
    }

    /**
     * @return array{path: string, uploaded: ?string, error: ?string}
     */
    private function resolveImage(string $existing): array
    {
        $stored = DriverImageUploader::store($_FILES['profile_image'] ?? null);
        if ($stored['error'] !== null) {
            return ['path' => $existing, 'uploaded' => null, 'error' => $stored['error']];
        }
        if ($stored['path'] !== null) {
            return ['path' => $stored['path'], 'uploaded' => $stored['path'], 'error' => null];
        }
        if ((string) Request::post('remove_image', '') === '1') {
            return ['path' => '', 'uploaded' => null, 'error' => null];
        }
        $posted = trim((string) Request::post('profile_image_path', ''));
        if ($posted === '' || $posted === $existing) {
            return ['path' => $existing, 'uploaded' => null, 'error' => null];
        }
        if (DriverImageUploader::isSafePath($posted)) {
            return ['path' => $posted, 'uploaded' => null, 'error' => null];
        }

        return ['path' => $existing, 'uploaded' => null, 'error' => 'Profile image path is not valid.'];
    }

    private function saveError(PDOException $e, string $fallback): string
    {
        if ($this->isMissingTable($e)) {
            return 'Run migrations for vehicle module first.';
        }
        $message = $e->getMessage();
        if (str_contains($message, '1062') || str_contains($message, 'Duplicate')) {
            return 'That license number is already in use.';
        }

        return $fallback;
    }

    private function isMissingTable(PDOException $e): bool
    {
        $m = $e->getMessage();

        return str_contains($m, '42S02') || str_contains($m, "doesn't exist");
    }
}
