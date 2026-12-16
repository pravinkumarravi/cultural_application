<?php
declare(strict_types=1);

return [
    'up' => static function (string $driver): string {
        if ($driver === 'mysql') {
            return <<<SQL
ALTER TABLE disciplines
    ADD COLUMN min_age INT NOT NULL DEFAULT 18 AFTER gender_constraint,
    ADD COLUMN max_age INT NOT NULL DEFAULT 30 AFTER min_age,
    ADD COLUMN age_cutoff_date DATE NOT NULL DEFAULT '2026-07-01' AFTER max_age;
SQL;
        }

        return <<<SQL
ALTER TABLE disciplines ADD COLUMN min_age INTEGER NOT NULL DEFAULT 18;
ALTER TABLE disciplines ADD COLUMN max_age INTEGER NOT NULL DEFAULT 30;
ALTER TABLE disciplines ADD COLUMN age_cutoff_date TEXT NOT NULL DEFAULT '2026-07-01';
SQL;
    },
];
