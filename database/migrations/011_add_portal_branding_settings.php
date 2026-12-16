<?php
declare(strict_types=1);

return [
    'up' => static function (string $driver): string {
        if ($driver === 'mysql') {
            return <<<SQL
ALTER TABLE application_settings
    ADD COLUMN site_title VARCHAR(255) NOT NULL DEFAULT 'INTEGRAL COACH FACTORY, CHENNAI - 600 038' AFTER setting_key,
    ADD COLUMN site_subtitle VARCHAR(500) NOT NULL DEFAULT 'Recruitment Against Cultural Quota in Pay Level-2 (Junior Clerk / Technician Grade - III) :: [2026 - 2027]' AFTER site_title;
SQL;
        }

        return <<<SQL
ALTER TABLE application_settings ADD COLUMN site_title TEXT NOT NULL DEFAULT 'INTEGRAL COACH FACTORY, CHENNAI - 600 038';
ALTER TABLE application_settings ADD COLUMN site_subtitle TEXT NOT NULL DEFAULT 'Recruitment Against Cultural Quota in Pay Level-2 (Junior Clerk / Technician Grade - III) :: [2026 - 2027]';
SQL;
    },
];
