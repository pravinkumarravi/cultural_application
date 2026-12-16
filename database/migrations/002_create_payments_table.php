<?php
declare(strict_types=1);

return [
    'up' => static function (string $driver): string {
        if ($driver === 'mysql') {
            return <<<SQL
CREATE TABLE IF NOT EXISTS payments (
    id INT AUTO_INCREMENT PRIMARY KEY,
    cultrno VARCHAR(32) NOT NULL,
    transaction_ref VARCHAR(64) NOT NULL UNIQUE,
    payment_mode VARCHAR(40) NOT NULL,
    amount DECIMAL(10,2) NOT NULL,
    status VARCHAR(20) NOT NULL DEFAULT 'SUCCESS',
    paid_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (cultrno) REFERENCES applications(cultrno) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
SQL;
        }

        return <<<SQL
CREATE TABLE IF NOT EXISTS payments (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    cultrno TEXT NOT NULL,
    transaction_ref TEXT NOT NULL UNIQUE,
    payment_mode TEXT NOT NULL,
    amount REAL NOT NULL,
    status TEXT NOT NULL DEFAULT 'SUCCESS',
    paid_at TEXT DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (cultrno) REFERENCES applications(cultrno) ON DELETE CASCADE
);
SQL;
    },
];
