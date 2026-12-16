<?php
declare(strict_types=1);

return [
    'up' => static function (string $driver): string {
        if ($driver === 'mysql') {
            return <<<SQL
ALTER TABLE application_settings
    ADD COLUMN site_font VARCHAR(64) NOT NULL DEFAULT 'system-ui' AFTER site_subtitle;
SQL;
        }

        return <<<SQL
ALTER TABLE application_settings ADD COLUMN site_font TEXT NOT NULL DEFAULT 'system-ui';
SQL;
    },
];
