<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Request;
use App\Models\AdminNotification;
use App\Models\Application;
use App\Models\BlogPost;
use App\Models\Booking;
use App\Models\ContactMessage;
use App\Models\Service;
use App\Models\User;
use App\Models\VehicleBooking;

final class DashboardController extends AdminBaseController
{
    /** @template T @param callable():T $fn @param T $fallback @return T */
    private function safe(callable $fn, $fallback)
    {
        try {
            return $fn();
        } catch (\Throwable $e) {
            error_log('[admin.dashboard] ' . $e->getMessage());
            return $fallback;
        }
    }

    public function htmlAlias(): void
    {
        $this->redirect('/admin');
    }

    public function index(): void
    {
        $this->requireAuth();

        $chartYear = (int) Request::get('year', (int) date('Y'));
        $maxYear = (int) date('Y') + 1;
        if ($chartYear < 2000 || $chartYear > $maxYear) {
            $chartYear = (int) date('Y');
        }

        view('admin.dashboard', [
            'totalApplications' => $this->safe(static fn(): int => Application::countAll(), 0),
            'totalServices' => $this->safe(static fn(): int => Service::countAll(), 0),
            'totalPosts' => $this->safe(static fn(): int => BlogPost::countAll(), 0),
            'totalUsers' => $this->safe(static fn(): int => User::countAll(), 0),
            'totalBookings' => $this->safe(static fn(): int => Booking::countAll(), 0),
            'totalVehicleBookings' => $this->safe(static fn(): int => VehicleBooking::countAll(), 0),
            'unreadEnquiries' => $this->safe(static fn(): int => ContactMessage::countUnread(), 0),
            'notificationCount' => $this->safe(static fn(): int => AdminNotification::unreadCount(), 0),
            'recentApplications' => $this->safe(static fn(): array => Application::latest(10), []),
            'recentContactMessages' => $this->safe(static fn(): array => ContactMessage::latest(10), []),
            'recentBookings' => $this->safe(static fn(): array => Booking::latest(8), []),
            'chartYear' => $chartYear,
            'monthlyApplications' => $this->safe(
                static function () use ($chartYear): array {
                    return Application::monthlyCounts($chartYear);
                },
                array_fill(0, 12, 0)
            ),
        ]);
    }
}
