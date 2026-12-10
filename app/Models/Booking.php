<?php

declare(strict_types=1);

namespace App\Models;

use App\Services\WhatsAppService;

final class Booking extends Model
{
    public static function create(array $data): string
    {
        $code = strtoupper(bin2hex(random_bytes(4)));
        $phone = (string) ($data['phone'] ?? '');
        $wa = WhatsAppService::formatPhone($phone);
        $cc = strtoupper(trim((string) ($data['country_code'] ?? '')));

        try {
            $stmt = self::pdo()->prepare('INSERT INTO bookings (code, type, full_name, phone, whatsapp_number, country_code, email, destination, travel_date, notes, status, created_at, updated_at) VALUES (:code, :type, :full_name, :phone, :whatsapp_number, :country_code, :email, :destination, :travel_date, :notes, :status, NOW(), NOW())');
            $stmt->execute([
                ':code' => $code,
                ':type' => (string) ($data['type'] ?? ''),
                ':full_name' => (string) ($data['full_name'] ?? ''),
                ':phone' => $phone,
                ':whatsapp_number' => $wa,
                ':country_code' => preg_match('/^[A-Z]{2}$/', $cc) ? $cc : null,
                ':email' => (string) ($data['email'] ?? ''),
                ':destination' => (string) ($data['destination'] ?? ''),
                ':travel_date' => (string) ($data['travel_date'] ?? ''),
                ':notes' => (string) ($data['notes'] ?? ''),
                ':status' => 'new',
            ]);
        } catch (\PDOException $e) {
            $msg = $e->getMessage();
            if (!str_contains($msg, '42S22') && !str_contains($msg, 'Unknown column')) {
                throw $e;
            }
            $stmt = self::pdo()->prepare('INSERT INTO bookings (code, type, full_name, phone, email, destination, travel_date, notes, status, created_at, updated_at) VALUES (:code, :type, :full_name, :phone, :email, :destination, :travel_date, :notes, :status, NOW(), NOW())');
            $stmt->execute([
                ':code' => $code,
                ':type' => (string) ($data['type'] ?? ''),
                ':full_name' => (string) ($data['full_name'] ?? ''),
                ':phone' => $phone,
                ':email' => (string) ($data['email'] ?? ''),
                ':destination' => (string) ($data['destination'] ?? ''),
                ':travel_date' => (string) ($data['travel_date'] ?? ''),
                ':notes' => (string) ($data['notes'] ?? ''),
                ':status' => 'new',
            ]);
        }

        return $code;
    }

    public static function findByCode(string $code): ?array
    {
        $stmt = self::pdo()->prepare('SELECT * FROM bookings WHERE code = :code LIMIT 1');
        $stmt->execute([':code' => $code]);
        $row = $stmt->fetch();
        return $row === false ? null : $row;
    }

    public static function latest(int $limit): array
    {
        $stmt = self::pdo()->prepare('SELECT * FROM bookings ORDER BY id DESC LIMIT :lim');
        $stmt->bindValue(':lim', $limit, \PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public static function countAll(): int
    {
        $stmt = self::pdo()->query('SELECT COUNT(*) AS c FROM bookings');
        $row = $stmt->fetch();

        return (int) ($row['c'] ?? 0);
    }

    public static function findById(int $id): ?array
    {
        $stmt = self::pdo()->prepare('SELECT * FROM bookings WHERE id = :id LIMIT 1');
        $stmt->bindValue(':id', $id, \PDO::PARAM_INT);
        $stmt->execute();
        $row = $stmt->fetch();

        return $row === false ? null : $row;
    }

    /**
     * @return array{rows: list<array<string,mixed>>, total: int, page: int, perPage: int, pageCount: int}
     */
    public static function paginate(string $q, string $type, string $status, int $page, int $perPage): array
    {
        $page = max(1, $page);
        $perPage = max(1, min(100, $perPage));
        $offset = ($page - 1) * $perPage;
        $where = ['1=1'];
        $params = [];
        $q = trim($q);
        if ($q !== '') {
            $where[] = '(code LIKE :q OR full_name LIKE :q OR phone LIKE :q OR email LIKE :q OR destination LIKE :q)';
            $params[':q'] = '%' . $q . '%';
        }
        if (in_array($type, ['visa', 'flight', 'hotel', 'insurance'], true)) {
            $where[] = 'type = :type';
            $params[':type'] = $type;
        }
        if (in_array($status, ['new', 'in_progress', 'confirmed', 'cancelled'], true)) {
            $where[] = 'status = :status';
            $params[':status'] = $status;
        }
        $whereSql = implode(' AND ', $where);
        $pdo = self::pdo();
        $count = $pdo->prepare("SELECT COUNT(*) AS cnt FROM bookings WHERE {$whereSql}");
        foreach ($params as $key => $value) {
            $count->bindValue($key, $value);
        }
        $count->execute();
        $total = (int) (($count->fetch()['cnt'] ?? 0));
        $stmt = $pdo->prepare("SELECT * FROM bookings WHERE {$whereSql} ORDER BY id DESC LIMIT :limit OFFSET :offset");
        foreach ($params as $key => $value) {
            $stmt->bindValue($key, $value);
        }
        $stmt->bindValue(':limit', $perPage, \PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, \PDO::PARAM_INT);
        $stmt->execute();
        $rows = $stmt->fetchAll() ?: [];
        $pageCount = (int) max(1, (int) ceil($total / $perPage));

        return ['rows' => $rows, 'total' => $total, 'page' => min($page, $pageCount), 'perPage' => $perPage, 'pageCount' => $pageCount];
    }

    public static function updateStatus(int $id, string $status): bool
    {
        $stmt = self::pdo()->prepare('UPDATE bookings SET status = :status, updated_at = NOW() WHERE id = :id');
        $stmt->bindValue(':id', $id, \PDO::PARAM_INT);
        $stmt->bindValue(':status', $status);

        return $stmt->execute();
    }
}
