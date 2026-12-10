<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Csrf;
use App\Core\Request;
use App\Core\Validator;
use App\Models\Booking;
use App\Services\WhatsAppService;

final class BookingController extends BaseController
{
    public function visa(): void
    {
        $this->store('visa');
    }

    public function flight(): void
    {
        $this->store('flight');
    }

    public function hotel(): void
    {
        $this->store('hotel');
    }

    public function insurance(): void
    {
        $this->store('insurance');
    }

    private function store(string $type): void
    {
        if (!Csrf::verify((string) Request::post('_token', ''))) {
            http_response_code(419);
            echo 'CSRF token mismatch';
            return;
        }

        $input = [
            'type' => $type,
            'full_name' => (string) Request::post('full_name', ''),
            'phone' => (string) Request::post('phone', ''),
            'email' => (string) Request::post('email', ''),
            'destination' => (string) Request::post('destination', ''),
            'travel_date' => (string) Request::post('travel_date', ''),
            'notes' => (string) Request::post('notes', ''),
        ];
        if ($type === 'hotel') {
            $input['check_out'] = trim((string) Request::post('check_out', ''));
            $input['guests'] = trim((string) Request::post('guests', ''));
            $input['hotel_name'] = trim((string) Request::post('hotel_name', ''));
            $input['hotel_id'] = trim((string) Request::post('hotel_id', ''));
        }

        $errors = Validator::errors([
            'full_name' => ['required', ['max', 120]],
            'phone' => ['required', ['max', 40]],
            'email' => ['email', ['max', 190]],
            'destination' => [['max', 120]],
            'travel_date' => [['max', 20]],
            'notes' => [['max', 2000]],
        ], $input);

        if ($type === 'hotel') {
            if (mb_strlen($input['check_out']) > 20) {
                $errors['check_out'][] = 'Too long.';
            }
            if (mb_strlen($input['guests']) > 40) {
                $errors['guests'][] = 'Too long.';
            }
            if (mb_strlen($input['hotel_name']) > 180) {
                $errors['hotel_name'][] = 'Too long.';
            }
            $checkIn = trim($input['travel_date']);
            $checkOut = $input['check_out'];
            if ($checkIn !== '' && $checkOut !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $checkIn) === 1 && preg_match('/^\d{4}-\d{2}-\d{2}$/', $checkOut) === 1 && $checkOut < $checkIn) {
                $errors['check_out'][] = 'Check-out is before check-in.';
            }
        }

        if ($errors !== []) {
            $_SESSION['flash_errors'] = $errors;
            $_SESSION['flash_old'] = $input;
            $back = match ($type) {
                'visa' => '/visas#visa-book',
                'insurance' => '/insurance#insurance-quote',
                'hotel' => '/hotels#hotel-book',
                default => '/',
            };
            $this->redirect($back);
        }

        if ($type === 'hotel') {
            $lines = [];
            if ($input['hotel_name'] !== '') {
                $idBit = preg_match('/^\d+$/', $input['hotel_id']) === 1 ? ' (#' . $input['hotel_id'] . ')' : '';
                $lines[] = 'Selected hotel: ' . $input['hotel_name'] . $idBit;
            }
            if ($input['check_out'] !== '') {
                $lines[] = 'Check-out: ' . $input['check_out'];
            }
            if ($input['guests'] !== '') {
                $lines[] = 'Guests: ' . $input['guests'];
            }
            if ($lines !== []) {
                $notes = trim($input['notes']);
                $merged = implode("\n", $lines) . ($notes !== '' ? "\n" . $notes : '');
                if (mb_strlen($merged) > 2000) {
                    $_SESSION['flash_errors'] = ['notes' => ['Too long.']];
                    $_SESSION['flash_old'] = $input;
                    $this->redirect('/hotels#hotel-book');
                }
                $input['notes'] = $merged;
            }
            unset($input['check_out'], $input['guests'], $input['hotel_name'], $input['hotel_id']);
        }

        $code = Booking::create($input);
        try {
            $msg = WhatsAppService::renderTemplate('whatsapp_tpl_new_order', [
                'name' => (string) $input['full_name'],
                'code' => $code,
                'status' => 'new',
                'service' => strtoupper((string) $type),
            ]);
            WhatsAppService::sendText((string) $input['phone'], $msg, 'booking.created', null);
        } catch (\Throwable) {
        }
        $this->redirect('/booking/confirmation/' . $code);
    }

    public function confirmation(string $code): void
    {
        $booking = Booking::findByCode($code);
        if ($booking === null) {
            http_response_code(404);
            view('errors.404', ['path' => '/booking/confirmation/' . $code]);
            return;
        }

        view('pages.booking_confirmation', [
            'booking' => $booking,
        ]);
    }
}
