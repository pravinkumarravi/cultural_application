<?php
declare(strict_types=1);

return [
    'up' => static function (string $driver): string {
        if ($driver === 'mysql') {
            return <<<SQL
CREATE TABLE IF NOT EXISTS helpdesk_tickets (
    id INT AUTO_INCREMENT PRIMARY KEY,
    ticket_no VARCHAR(32) NOT NULL UNIQUE,
    is_registered TINYINT(1) NOT NULL DEFAULT 0,
    cultrno VARCHAR(32) DEFAULT '',
    applicant_name VARCHAR(150) NOT NULL,
    mobile_no VARCHAR(15) NOT NULL,
    email VARCHAR(150) NOT NULL,
    category VARCHAR(80) NOT NULL,
    subject VARCHAR(200) NOT NULL,
    message TEXT NOT NULL,
    status VARCHAR(30) NOT NULL DEFAULT 'OPEN',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
SQL;
        }

        return <<<SQL
CREATE TABLE IF NOT EXISTS helpdesk_tickets (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    ticket_no TEXT NOT NULL UNIQUE,
    is_registered INTEGER NOT NULL DEFAULT 0,
    cultrno TEXT DEFAULT '',
    applicant_name TEXT NOT NULL,
    mobile_no TEXT NOT NULL,
    email TEXT NOT NULL,
    category TEXT NOT NULL,
    subject TEXT NOT NULL,
    message TEXT NOT NULL,
    status TEXT NOT NULL DEFAULT 'OPEN',
    created_at TEXT DEFAULT CURRENT_TIMESTAMP
);
SQL;
    },
];
