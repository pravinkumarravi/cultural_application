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

define('PORTAL_FONT_PRESETS', [
    'system-ui' => [
        'label' => 'System Default (Segoe UI / Roboto)',
        'css' => 'system-ui, -apple-system, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif',
    ],
    'roboto' => [
        'label' => 'Roboto (Google Font)',
        'css' => '"Roboto", system-ui, sans-serif',
    ],
    'open-sans' => [
        'label' => 'Open Sans (Google Font)',
        'css' => '"Open Sans", system-ui, sans-serif',
    ],
    'inter' => [
        'label' => 'Inter (Google Font)',
        'css' => '"Inter", system-ui, sans-serif',
    ],
    'poppins' => [
        'label' => 'Poppins (Google Font)',
        'css' => '"Poppins", system-ui, sans-serif',
    ],
    'lato' => [
        'label' => 'Lato (Google Font)',
        'css' => '"Lato", system-ui, sans-serif',
    ],
    'montserrat' => [
        'label' => 'Montserrat (Google Font)',
        'css' => '"Montserrat", system-ui, sans-serif',
    ],
    'noto-sans' => [
        'label' => 'Noto Sans (Google Font)',
        'css' => '"Noto Sans", system-ui, sans-serif',
    ],
    'nunito' => [
        'label' => 'Nunito (Google Font)',
        'css' => '"Nunito", system-ui, sans-serif',
    ],
    'raleway' => [
        'label' => 'Raleway (Google Font)',
        'css' => '"Raleway", system-ui, sans-serif',
    ],
    'ubuntu' => [
        'label' => 'Ubuntu (Google Font)',
        'css' => '"Ubuntu", system-ui, sans-serif',
    ],
    'pt-sans' => [
        'label' => 'PT Sans (Google Font)',
        'css' => '"PT Sans", system-ui, sans-serif',
    ],
    'rubik' => [
        'label' => 'Rubik (Google Font)',
        'css' => '"Rubik", system-ui, sans-serif',
    ],
    'work-sans' => [
        'label' => 'Work Sans (Google Font)',
        'css' => '"Work Sans", system-ui, sans-serif',
    ],
    'merriweather' => [
        'label' => 'Merriweather Serif (Google Font)',
        'css' => '"Merriweather", Georgia, serif',
    ],
    'playfair-display' => [
        'label' => 'Playfair Display Serif (Google Font)',
        'css' => '"Playfair Display", Georgia, serif',
    ],
    'sans-clean' => [
        'label' => 'Clean Sans (Calibri / Arial)',
        'css' => 'Calibri, "Helvetica Neue", Arial, sans-serif',
    ],
    'classic-serif' => [
        'label' => 'Official Serif (Georgia / Times New Roman)',
        'css' => 'Georgia, "Times New Roman", Times, serif',
    ],
]);

/**
 * @return array{title: string, subtitle: string, font_key: string, font_css: string}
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
        'font_key' => 'system-ui',
        'font_css' => PORTAL_FONT_PRESETS['system-ui']['css'],
    ];

    if (class_exists('Database', false)) {
        try {
            $row = Database::getConnection()
                ->query("SELECT site_title, site_subtitle, site_font FROM application_settings WHERE setting_key = 'application_window' LIMIT 1")
                ->fetch();
            if ($row) {
                if (!empty($row['site_title'])) {
                    $cached['title'] = (string) $row['site_title'];
                }
                if (!empty($row['site_subtitle'])) {
                    $cached['subtitle'] = (string) $row['site_subtitle'];
                }
                $fk = (string) ($row['site_font'] ?? 'system-ui');
                if (isset(PORTAL_FONT_PRESETS[$fk])) {
                    $cached['font_key'] = $fk;
                    $cached['font_css'] = PORTAL_FONT_PRESETS[$fk]['css'];
                }
            }
        } catch (Throwable) {
            // Fallback to constants
        }
    }

    return $cached;
}
