<?php

declare(strict_types=1);

return [
    'up' => function (PDO $pdo): void {
        $add = static function (PDO $pdo, string $sql) : void {
            try {
                $pdo->exec($sql);
            } catch (\PDOException $e) {
                if (stripos($e->getMessage(), 'Duplicate column') === false) {
                    throw $e;
                }
            }
        };
        $add($pdo, "ALTER TABLE home_banners ADD COLUMN show_hero_content TINYINT(1) NOT NULL DEFAULT 1 AFTER show_image");
        $add($pdo, "ALTER TABLE home_banners ADD COLUMN image_position VARCHAR(20) NOT NULL DEFAULT 'cover' AFTER show_hero_content");
        $add($pdo, 'ALTER TABLE home_banners ADD COLUMN mobile_image_path VARCHAR(500) NULL AFTER image_path');
        $add($pdo, 'ALTER TABLE home_banners ADD COLUMN link_url VARCHAR(500) NULL AFTER mobile_image_path');
        $add($pdo, 'ALTER TABLE home_banners ADD COLUMN desktop_image_path VARCHAR(500) NULL AFTER link_url');
        $add($pdo, 'ALTER TABLE home_banners ADD COLUMN tablet_image_path VARCHAR(500) NULL AFTER desktop_image_path');
        $add($pdo, 'ALTER TABLE home_banners ADD COLUMN responsive_mobile_path VARCHAR(500) NULL AFTER tablet_image_path');
    },
    'down' => function (PDO $pdo): void {
        try {
            $pdo->exec('ALTER TABLE home_banners DROP COLUMN image_position');
        } catch (\PDOException) {
        }
        try {
            $pdo->exec('ALTER TABLE home_banners DROP COLUMN show_hero_content');
        } catch (\PDOException) {
        }
    },
];
