<?php
declare(strict_types=1);

return [
    'up' => static function (string $driver): string {
        $guitarNorms = json_encode([
            'Possessing Degree Certificate in Guitar from govt.recognized Institute.',
            'Possessing Diploma Certificate in Guitar from govt.recognized Institute.',
        ], JSON_UNESCAPED_SLASHES);

        $drumsNorms = json_encode([
            'Possessing Degree Certificate in Drums from govt.recognized Institute.',
            'Possessing Diploma Certificate in Drums from govt.recognized Institute.',
        ], JSON_UNESCAPED_SLASHES);

        if ($driver === 'mysql') {
            return <<<SQL
CREATE TABLE IF NOT EXISTS disciplines (
    id INT AUTO_INCREMENT PRIMARY KEY,
    code VARCHAR(64) NOT NULL UNIQUE,
    title VARCHAR(150) NOT NULL,
    instrument VARCHAR(80) NOT NULL,
    level_label VARCHAR(60) NOT NULL DEFAULT 'Pay Level-2',
    gender_constraint VARCHAR(10) NOT NULL DEFAULT 'M',
    image_path VARCHAR(255) NOT NULL,
    norms_json TEXT NOT NULL,
    sort_order INT NOT NULL DEFAULT 0,
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT IGNORE INTO disciplines (code, title, instrument, level_label, gender_constraint, image_path, norms_json, sort_order, is_active) VALUES
('Guitar[Male]', 'Guitar [Male]', 'Guitar', 'Pay Level-2', 'M', 'assets/img/disciplines/guitar_male.jpg', '{$guitarNorms}', 1, 1),
('Drums[Male]-L1', 'Drums [Male] - Level 1', 'Drums', 'Pay Level-1', 'M', 'assets/img/disciplines/drums_male_l1.jpg', '{$drumsNorms}', 2, 1),
('Drums[Male]-L2', 'Drums [Male] - Level 2', 'Drums', 'Pay Level-2', 'M', 'assets/img/disciplines/drums_male_l2.jpg', '{$drumsNorms}', 3, 1);
SQL;
        }

        return <<<SQL
CREATE TABLE IF NOT EXISTS disciplines (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    code TEXT NOT NULL UNIQUE,
    title TEXT NOT NULL,
    instrument TEXT NOT NULL,
    level_label TEXT NOT NULL DEFAULT 'Pay Level-2',
    gender_constraint TEXT NOT NULL DEFAULT 'M',
    image_path TEXT NOT NULL,
    norms_json TEXT NOT NULL,
    sort_order INTEGER NOT NULL DEFAULT 0,
    is_active INTEGER NOT NULL DEFAULT 1,
    created_at TEXT DEFAULT CURRENT_TIMESTAMP
);

INSERT OR IGNORE INTO disciplines (code, title, instrument, level_label, gender_constraint, image_path, norms_json, sort_order, is_active) VALUES
('Guitar[Male]', 'Guitar [Male]', 'Guitar', 'Pay Level-2', 'M', 'assets/img/disciplines/guitar_male.jpg', '{$guitarNorms}', 1, 1),
('Drums[Male]-L1', 'Drums [Male] - Level 1', 'Drums', 'Pay Level-1', 'M', 'assets/img/disciplines/drums_male_l1.jpg', '{$drumsNorms}', 2, 1),
('Drums[Male]-L2', 'Drums [Male] - Level 2', 'Drums', 'Pay Level-2', 'M', 'assets/img/disciplines/drums_male_l2.jpg', '{$drumsNorms}', 3, 1);
SQL;
    },
];
