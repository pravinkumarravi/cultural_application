<?php
declare(strict_types=1);

return [
    'up' => static function (string $driver): string {
        if ($driver === 'mysql') {
            return <<<SQL
CREATE TABLE IF NOT EXISTS application_settings (
    id INT AUTO_INCREMENT PRIMARY KEY,
    setting_key VARCHAR(64) NOT NULL UNIQUE,
    open_at DATETIME NOT NULL,
    close_at DATETIME NOT NULL,
    closed_message TEXT NULL,
    updated_by VARCHAR(64) DEFAULT '',
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT IGNORE INTO application_settings (setting_key, open_at, close_at, closed_message, updated_by)
VALUES (
    'application_window',
    '2026-12-01 00:00:00',
    '2027-01-31 23:59:59',
    'Online applications are currently closed. You may still print your previously submitted application.',
    'system'
);
SQL;
        }

        return <<<SQL
CREATE TABLE IF NOT EXISTS application_settings (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    setting_key TEXT NOT NULL UNIQUE,
    open_at TEXT NOT NULL,
    close_at TEXT NOT NULL,
    closed_message TEXT DEFAULT '',
    updated_by TEXT DEFAULT '',
    updated_at TEXT DEFAULT CURRENT_TIMESTAMP
);

INSERT OR IGNORE INTO application_settings (setting_key, open_at, close_at, closed_message, updated_by)
VALUES (
    'application_window',
    '2026-12-01 00:00:00',
    '2027-01-31 23:59:59',
    'Online applications are currently closed. You may still print your previously submitted application.',
    'system'
);
SQL;
    },
];
