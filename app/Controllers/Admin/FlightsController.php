<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Csrf;
use App\Core\Request;
use App\Models\ActivityLog;
use App\Models\Flight;

final class FlightsController extends AdminBaseController
{
    public function htmlAlias(): void
    {
        $this->redirect('/admin/flights');
    }

    public function index(): void
    {
        $this->requireAuth();

        $q = trim((string) Request::get('q', ''));
        $page = (int) Request::get('page', 1);
        $perPage = (int) Request::get('perPage', 10);
        $sort = (string) Request::get('sort', 'updated_at');
        $dir = (string) Request::get('dir', 'DESC');
        $status = (string) Request::get('status', 'all');

        $result = Flight::paginate($q, $page, $perPage, $sort, $dir, $status);

        $flashErrors = $_SESSION['flash_errors'] ?? [];
        $flashOld = $_SESSION['flash_old'] ?? [];
        $flashSuccess = $_SESSION['flash_success'] ?? null;
        $flashError = $_SESSION['flash_error'] ?? null;
        unset($_SESSION['flash_errors'], $_SESSION['flash_old'], $_SESSION['flash_success'], $_SESSION['flash_error']);

        view('admin.flights', [
            'q' => $q,
            'flights' => $result['rows'],
            'total' => $result['total'],
            'page' => $result['page'],
            'perPage' => $result['perPage'],
            'pageCount' => $result['pageCount'],
            'sort' => $sort,
            'dir' => strtoupper($dir) === 'ASC' ? 'ASC' : 'DESC',
            'status' => in_array($status, ['all', 'active', 'inactive', 'deal'], true) ? $status : 'all',
            'flashErrors' => $flashErrors,
            'flashOld' => $flashOld,
            'flashSuccess' => $flashSuccess,
            'flashError' => $flashError,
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

        $data = $this->payloadFromRequest();
        $errors = $this->validate($data);

        if ($errors) {
            $_SESSION['flash_errors'] = $errors;
            $_SESSION['flash_old'] = $data;
            $this->redirect('/admin/flights');
            return;
        }

        try {
            $id = Flight::create($data);
            $this->log('flight.create', $id);
            $_SESSION['flash_success'] = 'Flight created.';
        } catch (\Throwable $e) {
            $_SESSION['flash_error'] = 'Failed to create flight.';
            $_SESSION['flash_old'] = $data;
        }

        $this->redirect('/admin/flights');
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
            $_SESSION['flash_error'] = 'Invalid flight id.';
            $this->redirect('/admin/flights');
            return;
        }

        if (Flight::findById($id) === null) {
            $_SESSION['flash_error'] = 'Flight not found.';
            $this->redirect('/admin/flights');
            return;
        }

        $data = $this->payloadFromRequest();
        $errors = $this->validate($data);

        if ($errors) {
            $_SESSION['flash_errors'] = $errors;
            $_SESSION['flash_old'] = $data + ['id' => $id];
            $this->redirect('/admin/flights');
            return;
        }

        try {
            Flight::update($id, $data);
            $this->log('flight.update', $id);
            $_SESSION['flash_success'] = 'Flight updated.';
        } catch (\Throwable $e) {
            $_SESSION['flash_error'] = 'Failed to update flight.';
            $_SESSION['flash_old'] = $data + ['id' => $id];
        }

        $this->redirect('/admin/flights');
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
            $_SESSION['flash_error'] = 'Invalid flight id.';
            $this->redirect('/admin/flights');
            return;
        }

        $existing = Flight::findById($id);
        if ($existing === null) {
            $_SESSION['flash_error'] = 'Flight not found.';
            $this->redirect('/admin/flights');
            return;
        }

        $references = Flight::referencedBookingCount(
            $id,
            (string) ($existing['origin'] ?? ''),
            (string) ($existing['destination'] ?? '')
        );
        if ($references > 0) {
            $_SESSION['flash_error'] = 'This flight is linked to a booking, so it was kept.';
            $this->redirect('/admin/flights');
            return;
        }

        try {
            $deleted = Flight::delete($id);
            if ($deleted) {
                $this->log('flight.delete', $id);
            }
            $_SESSION['flash_success'] = $deleted ? 'Flight deleted.' : 'Nothing deleted.';
        } catch (\Throwable $e) {
            $_SESSION['flash_error'] = 'Failed to delete flight.';
        }

        $this->redirect('/admin/flights');
    }

    /**
     * @return array{title:string,summary:string,origin:string,destination:string,price_from:string,is_deal:int,is_active:int}
     */
    private function payloadFromRequest(): array
    {
        return [
            'title' => trim((string) Request::post('title', '')),
            'summary' => trim((string) Request::post('summary', '')),
            'origin' => trim((string) Request::post('origin', '')),
            'destination' => trim((string) Request::post('destination', '')),
            'price_from' => trim((string) Request::post('price_from', '')),
            'is_deal' => (int) Request::post('is_deal', 0) === 1 ? 1 : 0,
            'is_active' => (int) Request::post('is_active', 0) === 1 ? 1 : 0,
        ];
    }

    /**
     * @param array{title:string,summary:string,origin:string,destination:string,price_from:string,is_deal:int,is_active:int} $data
     * @return array<string, list<string>>
     */
    private function validate(array $data): array
    {
        $errors = [];
        if ($data['title'] === '') {
            $errors['title'][] = 'Title is required.';
        } elseif (mb_strlen($data['title']) > 180) {
            $errors['title'][] = 'Title must be 180 characters or fewer.';
        }
        if (mb_strlen($data['summary']) > 255) {
            $errors['summary'][] = 'Summary must be 255 characters or fewer.';
        }
        if ($data['origin'] === '') {
            $errors['origin'][] = 'Origin is required.';
        } elseif (mb_strlen($data['origin']) > 120) {
            $errors['origin'][] = 'Origin must be 120 characters or fewer.';
        }
        if ($data['destination'] === '') {
            $errors['destination'][] = 'Destination is required.';
        } elseif (mb_strlen($data['destination']) > 120) {
            $errors['destination'][] = 'Destination must be 120 characters or fewer.';
        }
        if (mb_strlen($data['price_from']) > 40) {
            $errors['price_from'][] = 'Price must be 40 characters or fewer.';
        } elseif ($data['price_from'] !== '' && preg_match('/\d/', $data['price_from']) !== 1) {
            $errors['price_from'][] = 'Enter a price that includes a number.';
        }

        return $errors;
    }

    private function log(string $action, int $id): void
    {
        try {
            ActivityLog::record(isset($_SESSION['admin_id']) ? (int) $_SESSION['admin_id'] : null, $action, 'flight', $id, null);
        } catch (\Throwable $e) {
        }
    }
}
