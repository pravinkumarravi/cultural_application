<?php
declare(strict_types=1);

return [
    'up' => static function (string $driver): string {
        $hash = password_hash('Admin@123', PASSWORD_DEFAULT);

        if ($driver === 'mysql') {
            return <<<SQL
CREATE TABLE IF NOT EXISTS admin_users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(64) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    full_name VARCHAR(120) NOT NULL DEFAULT 'Administrator',
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT IGNORE INTO admin_users (username, password_hash, full_name, is_active)
VALUES ('admin', '{$hash}', 'Personnel Branch Admin', 1);
SQL;
        }

        return <<<SQL
CREATE TABLE IF NOT EXISTS admin_users (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    username TEXT NOT NULL UNIQUE,
    password_hash TEXT NOT NULL,
    full_name TEXT NOT NULL DEFAULT 'Administrator',
    is_active INTEGER NOT NULL DEFAULT 1,
    created_at TEXT DEFAULT CURRENT_TIMESTAMP
);

INSERT OR IGNORE INTO admin_users (username, password_hash, full_name, is_active)
VALUES ('admin', '{$hash}', 'Personnel Branch Admin', 1);
SQL;
    },
];
