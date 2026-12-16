<?php
declare(strict_types=1);

define('INSTITUTE_NAME', 'INTEGRAL COACH FACTORY, CHENNAI - 600 038');
define('PORTAL_TITLE', 'Recruitment Against Cultural Quota in Pay Level-2');
define('PORTAL_SUBTITLE', 'Recruitment Against Cultural Quota in Pay Level-2 (Junior Clerk / Technician Grade - III) :: [2026 - 2027]');

define('UPLOAD_DIR', __DIR__ . '/../uploads');
define('LOG_DIR', __DIR__ . '/../logs');

define('CULTURAL_DISCIPLINES', [
    'Guitar[Male]' => [
        'label' => 'Guitar [Male]',
        'subtitle' => 'Pay Level-2 (Junior Clerk / Technician Grade-III)',
        'norms' => [
            'Possessing Degree Certificate in Guitar from govt.recognized Institute.',
            'Possessing Diploma Certificate in Guitar from govt.recognized Institute.',
        ],
    ],
    'Drums[Male]' => [
        'label' => 'Drums [Male]',
        'subtitle' => 'Pay Level-2 (Junior Clerk / Technician Grade-III)',
        'norms' => [
            'Possessing Degree Certificate in Drums from govt.recognized Institute.',
            'Possessing Diploma Certificate in Drums from govt.recognized Institute.',
        ],
    ],
]);

function start_secure_session(): void
{
    if (session_status() === PHP_SESSION_NONE) {
        session_start([
            'cookie_httponly' => true,
            'cookie_samesite' => 'Lax',
        ]);
    }
}

function e(?string $value): string
{
    return htmlspecialchars($value ?? '', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function clean_input(?string $value): string
{
    return trim((string) ($value ?? ''));
}
