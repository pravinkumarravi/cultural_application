<?php
declare(strict_types=1);

return [
    'up' => static function (string $driver): string {
        $superHash = password_hash('SuperIcf@2026', PASSWORD_DEFAULT);

        if ($driver === 'mysql') {
            return <<<SQL
ALTER TABLE admin_users
    ADD COLUMN role VARCHAR(20) NOT NULL DEFAULT 'admin' AFTER full_name;

INSERT IGNORE INTO admin_users (username, password_hash, full_name, role, is_active)
VALUES ('superadmin', '{$superHash}', 'Super Administrator', 'superadmin', 1);

ALTER TABLE applications
    ADD COLUMN application_status VARCHAR(20) NOT NULL DEFAULT 'PENDING' AFTER payment_status,
    ADD COLUMN status_remark TEXT NULL AFTER application_status,
    ADD COLUMN reviewed_by VARCHAR(64) DEFAULT '' AFTER status_remark,
    ADD COLUMN reviewed_at DATETIME NULL AFTER reviewed_by;
SQL;
        }

        return <<<SQL
ALTER TABLE admin_users ADD COLUMN role TEXT NOT NULL DEFAULT 'admin';

INSERT OR IGNORE INTO admin_users (username, password_hash, full_name, role, is_active)
VALUES ('superadmin', '{$superHash}', 'Super Administrator', 'superadmin', 1);

ALTER TABLE applications ADD COLUMN application_status TEXT NOT NULL DEFAULT 'PENDING';
ALTER TABLE applications ADD COLUMN status_remark TEXT DEFAULT '';
ALTER TABLE applications ADD COLUMN reviewed_by TEXT DEFAULT '';
ALTER TABLE applications ADD COLUMN reviewed_at TEXT DEFAULT '';
SQL;
    },
];
