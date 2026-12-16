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

/**
 * @return array{title: string, subtitle: string}
 */
function portal_branding(): array
{
    static $cached = null;
    if ($cached !== null) {
        return $cached;
    }

    $cached = [
        'title' => INSTITUTE_NAME,
        'subtitle' => PORTAL_SUBTITLE,
    ];

    if (class_exists('Database', false)) {
        try {
            $row = Database::getConnection()
                ->query("SELECT site_title, site_subtitle FROM application_settings WHERE setting_key = 'application_window' LIMIT 1")
                ->fetch();
            if ($row) {
                if (!empty($row['site_title'])) {
                    $cached['title'] = (string) $row['site_title'];
                }
                if (!empty($row['site_subtitle'])) {
                    $cached['subtitle'] = (string) $row['site_subtitle'];
                }
            }
        } catch (Throwable) {
            // Fallback to constants
        }
    }

    return $cached;
}
