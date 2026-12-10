<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Csrf;
use App\Core\Request;
use App\Models\ActivityLog;
use App\Models\Booking;
use App\Models\Setting;
use PDOException;

final class BookingsController extends AdminBaseController
{
    public function index(): void
    {
        $this->requireOfficeAccess();

        $q = trim((string) Request::get('q', ''));
        $type = trim((string) Request::get('type', 'all'));
        $status = trim((string) Request::get('status', 'all'));
        $page = (int) Request::get('page', 1);
        $s = Setting::allKeyed();
        $siteName = (string) ($s['site_name'] ?? 'APX');

        try {
            $result = Booking::paginate($q, $type, $status, $page, 15);
            $totalAll = Booking::countAll();
        } catch (PDOException $e) {
            $result = ['rows' => [], 'total' => 0, 'page' => 1, 'perPage' => 15, 'pageCount' => 1];
            $totalAll = 0;
            $_SESSION['flash_error'] = str_contains($e->getMessage(), '42S02')
                ? 'The bookings table is missing.'
                : 'Service bookings could not be loaded.';
        }

        $flashSuccess = $_SESSION['flash_success'] ?? null;
        $flashError = $_SESSION['flash_error'] ?? null;
        unset($_SESSION['flash_success'], $_SESSION['flash_error']);

        view('admin.bookings', [
            'title' => 'APX Admin - Service Bookings',
            'pageKey' => 'bookings',
            'pageTitle' => 'Service Bookings',
            'crumb' => $siteName . ' / Service Bookings',
            'q' => $q,
            'type' => $type,
            'status' => $status,
            'bookings' => $result['rows'],
            'total' => $result['total'],
            'totalAll' => $totalAll,
            'page' => $result['page'],
            'pageCount' => $result['pageCount'],
            'flashSuccess' => $flashSuccess,
            'flashError' => $flashError,
        ]);
    }

    public function updateStatus(): void
    {
        $this->requireOfficeAccess();
        if (!Csrf::verify((string) Request::post('_token', ''))) {
            http_response_code(419);
            echo 'CSRF token mismatch';

            return;
        }

        $id = (int) Request::post('id', 0);
        $status = trim((string) Request::post('status', ''));
        if ($id < 1 || !in_array($status, ['new', 'in_progress', 'confirmed', 'cancelled'], true)) {
            $_SESSION['flash_error'] = 'Choose a valid booking status.';
            $this->redirectBack();

            return;
        }

        $existing = Booking::findById($id);
        if ($existing === null) {
            $_SESSION['flash_error'] = 'Booking not found.';
            $this->redirectBack();

            return;
        }

        Booking::updateStatus($id, $status);
        try {
            ActivityLog::record(isset($_SESSION['admin_id']) ? (int) $_SESSION['admin_id'] : null, 'booking.status', 'booking', $id, $status);
        } catch (\Throwable $e) {
        }
        $_SESSION['flash_success'] = 'Booking ' . (string) ($existing['code'] ?? '') . ' marked ' . str_replace('_', ' ', $status) . '.';
        $this->redirectBack();
    }

    private function requireOfficeAccess(): void
    {
        $this->requireAuth();
        $admin = $this->currentAdmin();
        $role = strtolower(trim((string) ($admin['role'] ?? '')));
        if ($role === 'driver') {
            $_SESSION['flash_error'] = 'You do not have permission for service bookings.';
            $this->redirect('/admin');
        }
    }

    private function redirectBack(): void
    {
        $parts = [];
        foreach (['q' => 'return_q', 'type' => 'return_type', 'status' => 'return_status'] as $key => $field) {
            $value = trim((string) Request::post($field, ''));
            if ($value !== '' && $value !== 'all') {
                $parts[] = $key . '=' . rawurlencode($value);
            }
        }
        $page = (int) Request::post('return_page', 1);
        if ($page > 1) {
            $parts[] = 'page=' . $page;
        }
        $this->redirect('/admin/bookings' . ($parts !== [] ? '?' . implode('&', $parts) : ''));
    }
}
