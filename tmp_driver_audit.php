<?php

declare(strict_types=1);

require __DIR__ . '/app/bootstrap.php';

use App\Core\Db;
use App\Models\Driver;

$pdo = Db::pdo();
$tables = $pdo->query("SHOW TABLES LIKE 'drivers'")->fetchAll();
echo 'drivers_table=' . count($tables) . PHP_EOL;
if ($tables !== []) {
    foreach ($pdo->query('SHOW COLUMNS FROM drivers') as $col) {
        echo $col['Field'] . ' ' . $col['Type'] . PHP_EOL;
    }
    echo 'count=' . $pdo->query('SELECT COUNT(*) FROM drivers')->fetchColumn() . PHP_EOL;
    foreach ($pdo->query('SELECT id, name, phone, license_number, status, is_active, profile_image_path FROM drivers ORDER BY id LIMIT 20') as $row) {
        echo json_encode($row, JSON_UNESCAPED_UNICODE) . PHP_EOL;
    }
}
echo 'schemaReady=' . (Driver::schemaReady() ? 'yes' : 'no') . PHP_EOL;
try {
    echo 'bookings_with_driver=' . $pdo->query('SELECT COUNT(*) FROM vehicle_bookings WHERE driver_id IS NOT NULL')->fetchColumn() . PHP_EOL;
} catch (Throwable $e) {
    echo 'bookings_query=' . $e->getMessage() . PHP_EOL;
}
try {
    echo 'branches=' . $pdo->query('SELECT COUNT(*) FROM branches')->fetchColumn() . PHP_EOL;
} catch (Throwable $e) {
    echo 'branches=' . $e->getMessage() . PHP_EOL;
}
try {
    $result = Driver::paginate('a', 1, 15);
    echo 'search_total=' . $result['total'] . PHP_EOL;
} catch (Throwable $e) {
    echo 'search_error=' . $e->getMessage() . PHP_EOL;
}
