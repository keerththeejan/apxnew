<?php

declare(strict_types=1);

return [
    'up' => function (PDO $pdo): void {
        try {
            $pdo->exec('ALTER TABLE hotels ADD COLUMN image_path VARCHAR(255) NULL AFTER price_from');
        } catch (\PDOException $e) {
            if (stripos($e->getMessage(), 'Duplicate column') === false) {
                throw $e;
            }
        }
    },
    'down' => function (PDO $pdo): void {
        try {
            $pdo->exec('ALTER TABLE hotels DROP COLUMN image_path');
        } catch (\PDOException) {
        }
    },
];
