<?php
declare(strict_types=1);

return [
    'up' => static function (string $driver): string {
        if ($driver === 'mysql') {
            return <<<SQL
ALTER TABLE applications
    MODIFY COLUMN application_status VARCHAR(30) NOT NULL DEFAULT 'SUBMITTED';

UPDATE applications SET application_status = 'SUBMITTED' WHERE application_status = 'PENDING' OR application_status = '';
UPDATE applications SET application_status = 'SHORTLISTED' WHERE application_status = 'APPROVED';
SQL;
        }

        return <<<SQL
UPDATE applications SET application_status = 'SUBMITTED' WHERE application_status = 'PENDING' OR application_status = '';
UPDATE applications SET application_status = 'SHORTLISTED' WHERE application_status = 'APPROVED';
SQL;
    },
];
