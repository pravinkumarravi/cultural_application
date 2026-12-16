<?php
declare(strict_types=1);

return [
    'up' => static function (string $driver): string {
        if ($driver === 'mysql') {
            return <<<SQL
CREATE TABLE IF NOT EXISTS faqs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    question VARCHAR(500) NOT NULL,
    answer TEXT NOT NULL,
    sort_order INT NOT NULL DEFAULT 0,
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT INTO faqs (question, answer, sort_order, is_active)
SELECT * FROM (
    SELECT '1. What disciplines are notified for Cultural Quota 2026-2027?' AS question,
           'Guitar[Male] and Drums[Male] (Level 1 & Level 2) in Pay Level-2 (Junior Clerk / Technician Grade - III).' AS answer,
           1 AS sort_order,
           1 AS is_active
    UNION ALL
    SELECT '2. What are the file format and size limits for uploads?',
           'Photograph, Signature, and Thumb Impression must be JPG/JPEG (2 KB to 400 KB). Community, Educational, and Supporting Cultural Documents (1-8) must be PDF (20 KB to 4 MB).',
           2,
           1
    UNION ALL
    SELECT '3. How do I pay the examination fee or print my application?',
           'Use your generated Registration Number (e.g. ICF-CUL-2027-0001) and Date of Birth on the Payment Gateway or the Print Application modal on the Home page.',
           3,
           1
) AS seed
WHERE NOT EXISTS (SELECT 1 FROM faqs LIMIT 1);
SQL;
        }

        return <<<SQL
CREATE TABLE IF NOT EXISTS faqs (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    question TEXT NOT NULL,
    answer TEXT NOT NULL,
    sort_order INTEGER NOT NULL DEFAULT 0,
    is_active INTEGER NOT NULL DEFAULT 1,
    created_at TEXT DEFAULT CURRENT_TIMESTAMP,
    updated_at TEXT DEFAULT CURRENT_TIMESTAMP
);

INSERT INTO faqs (question, answer, sort_order, is_active)
SELECT '1. What disciplines are notified for Cultural Quota 2026-2027?',
       'Guitar[Male] and Drums[Male] (Level 1 & Level 2) in Pay Level-2 (Junior Clerk / Technician Grade - III).',
       1, 1
WHERE NOT EXISTS (SELECT 1 FROM faqs);

INSERT INTO faqs (question, answer, sort_order, is_active)
SELECT '2. What are the file format and size limits for uploads?',
       'Photograph, Signature, and Thumb Impression must be JPG/JPEG (2 KB to 400 KB). Community, Educational, and Supporting Cultural Documents (1-8) must be PDF (20 KB to 4 MB).',
       2, 1
WHERE (SELECT COUNT(*) FROM faqs) = 1;

INSERT INTO faqs (question, answer, sort_order, is_active)
SELECT '3. How do I pay the examination fee or print my application?',
       'Use your generated Registration Number (e.g. ICF-CUL-2027-0001) and Date of Birth on the Payment Gateway or the Print Application modal on the Home page.',
       3, 1
WHERE (SELECT COUNT(*) FROM faqs) = 2;
SQL;
    },
];
