<?php
declare(strict_types=1);

return [
    'up' => static function (string $driver): string {
        if ($driver === 'mysql') {
            return <<<SQL
ALTER TABLE application_settings
    ADD COLUMN app_no_prefix VARCHAR(32) NOT NULL DEFAULT 'ICF-CUL-2027-' AFTER site_subtitle,
    ADD COLUMN app_no_padding INT NOT NULL DEFAULT 4 AFTER app_no_prefix,
    ADD COLUMN app_no_next_seq INT NOT NULL DEFAULT 1 AFTER app_no_padding;
SQL;
        }

        return <<<SQL
ALTER TABLE application_settings ADD COLUMN app_no_prefix TEXT NOT NULL DEFAULT 'ICF-CUL-2027-';
ALTER TABLE application_settings ADD COLUMN app_no_padding INTEGER NOT NULL DEFAULT 4;
ALTER TABLE application_settings ADD COLUMN app_no_next_seq INTEGER NOT NULL DEFAULT 1;
SQL;
    },
];
