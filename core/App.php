<?php
/**
 * ABAppointments - Application Bootstrap
 */

// Load configuration
require_once __DIR__ . '/../config/config.php';

// Error handling
if (AB_DEBUG) {
    error_reporting(E_ALL);
    ini_set('display_errors', '1');
} else {
    error_reporting(0);
    ini_set('display_errors', '0');
}

// Timezone
date_default_timezone_set(AB_TIMEZONE);

// Session
if (session_status() === PHP_SESSION_NONE) {
    session_name(AB_SESSION_NAME);
    session_set_cookie_params([
        'lifetime' => AB_SESSION_LIFETIME,
        'path' => '/',
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

// Core classes
require_once __DIR__ . '/Database.php';
require_once __DIR__ . '/Auth.php';
require_once __DIR__ . '/Mailer.php';
require_once __DIR__ . '/Settings.php';
require_once __DIR__ . '/AppointmentManager.php';
require_once __DIR__ . '/GoogleCalendar.php';
require_once __DIR__ . '/CalDAV.php';
require_once __DIR__ . '/Waitlist.php';
require_once __DIR__ . '/Reviews.php';
require_once __DIR__ . '/Tickets.php';
require_once __DIR__ . '/PdfWriter.php';
require_once __DIR__ . '/UrssafReport.php';
require_once __DIR__ . '/GitUpdater.php';
require_once __DIR__ . '/Loyalty.php';

/**
 * Helper functions
 */
function ab_url(string $path = ''): string {
    static $baseUrl = null;
    if ($baseUrl === null) {
        if (defined('AB_BASE_URL') && AB_BASE_URL !== '' && AB_BASE_URL !== 'http://localhost/ABAppointments') {
            $baseUrl = rtrim(AB_BASE_URL, '/');
        } elseif (isset($_SERVER['HTTP_HOST'])) {
            $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
            $scriptDir = dirname($_SERVER['SCRIPT_NAME']);
            // Go up one level if we're inside a subdirectory (public/, admin/, api/)
            if (preg_match('#/(public|admin|api)$#', $scriptDir)) {
                $scriptDir = dirname($scriptDir);
            }
            $baseUrl = $scheme . '://' . $_SERVER['HTTP_HOST'] . rtrim($scriptDir, '/');
        } else {
            $baseUrl = rtrim(AB_BASE_URL, '/');
        }
    }
    return $baseUrl . '/' . ltrim($path, '/');
}

function ab_escape(string $str): string {
    return htmlspecialchars($str, ENT_QUOTES, 'UTF-8');
}

function ab_safe_html(?string $str): string {
    if ($str === null || $str === '') return '';
    $allowed = '<b><i><u><strong><em><a><br><ul><ol><li><p><span><h5><h6><small><hr>';
    $clean = strip_tags($str, $allowed);
    // Remove dangerous attributes (on*, style with expression/url, javascript: in href)
    $clean = preg_replace('/\s+on\w+\s*=\s*["\'][^"\']*["\']/i', '', $clean);
    $clean = preg_replace('/\s+on\w+\s*=\s*\S+/i', '', $clean);
    $clean = preg_replace('/href\s*=\s*["\']?\s*javascript\s*:/i', 'href="', $clean);
    return $clean;
}

function ab_setting(string $key, string $default = ''): string {
    return Settings::get($key, $default);
}

// Modules that can be turned on/off from the "Fonctionnalités" admin settings tab.
// Key => the ab_setting() key holding its enabled flag ('1' by default so existing
// installs keep working exactly as before until an admin opts to disable something).
const AB_TOGGLEABLE_FEATURES = [
    'waitlist' => 'feature_waitlist_enabled',
    'reviews' => 'feature_reviews_enabled',
    'tickets' => 'feature_tickets_enabled',
    'deposits' => 'feature_deposits_enabled',
    'google_calendar' => 'feature_google_calendar_enabled',
    'loyalty' => 'feature_loyalty_enabled',
];

function ab_feature_enabled(string $feature): bool {
    $key = AB_TOGGLEABLE_FEATURES[$feature] ?? null;
    if (!$key) return true;
    return ab_setting($key, '1') === '1';
}

// Admin pages a shop owner may want to hide from the "provider" role (staff),
// e.g. a provider who should only see their own appointments, not Clients or
// Prestations. Admin accounts always have access to every page regardless of
// this map. Key => [label shown in Settings > Rôles, ab_setting() key].
// Pages not listed here (dashboard, profile) are always accessible to any
// authenticated user, and pages gated with Auth::requireAdmin() (Paramètres,
// Prestataires, Emails, URSSAF) stay admin-only and are not configurable here.
const AB_ROLE_RESTRICTABLE_MODULES = [
    'appointments' => ['label' => 'Rendez-vous', 'setting' => 'role_access_appointments'],
    'customers' => ['label' => 'Clients', 'setting' => 'role_access_customers'],
    'deposits' => ['label' => 'Acomptes', 'setting' => 'role_access_deposits'],
    'waitlist' => ['label' => "Liste d'attente", 'setting' => 'role_access_waitlist'],
    'reviews' => ['label' => 'Avis clients', 'setting' => 'role_access_reviews'],
    'tickets' => ['label' => 'Support (tickets)', 'setting' => 'role_access_tickets'],
    'services' => ['label' => 'Prestations', 'setting' => 'role_access_services'],
    'categories' => ['label' => 'Catégories', 'setting' => 'role_access_categories'],
    'booking-options' => ['label' => 'Options de réservation', 'setting' => 'role_access_booking_options'],
    'working-hours' => ['label' => 'Horaires', 'setting' => 'role_access_working_hours'],
    'holidays' => ['label' => 'Congés', 'setting' => 'role_access_holidays'],
    'day-exceptions' => ['label' => 'Exceptions', 'setting' => 'role_access_day_exceptions'],
    'loyalty' => ['label' => 'Fidélité', 'setting' => 'role_access_loyalty'],
];

// Admins always have full access; a provider's access to a restrictable module
// depends on the matching setting (enabled by default, so nothing changes for
// existing installs until an admin explicitly restricts something).
function ab_page_accessible(string $page): bool {
    if (Auth::isAdmin()) return true;
    $module = AB_ROLE_RESTRICTABLE_MODULES[$page] ?? null;
    if (!$module) return true;
    return ab_setting($module['setting'], '1') === '1';
}


function ab_format_date(string $datetime): string {
    $format = ab_setting('date_format', 'd/m/Y');
    return date($format, strtotime($datetime));
}

function ab_format_time(string $datetime): string {
    $format = ab_setting('time_format', 'H:i');
    return date($format, strtotime($datetime));
}

function ab_format_price(float $amount): string {
    $symbol = ab_setting('currency_symbol', '€');
    return number_format($amount, 2, ',', ' ') . ' ' . $symbol;
}

function ab_flash(string $type, string $message): void {
    $_SESSION['flash'][] = ['type' => $type, 'message' => $message];
}

function ab_get_flash(): array {
    $messages = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return $messages;
}

function ab_redirect(string $url): void {
    // Discard any buffered output so the Location header can be sent
    // even if the layout already started rendering HTML.
    while (ob_get_level() > 0) {
        ob_end_clean();
    }
    header('Location: ' . $url);
    exit;
}

function ab_json(array $data, int $code = 200): void {
    http_response_code($code);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}

function ab_generate_hash(): string {
    return bin2hex(random_bytes(16));
}

function ab_format_dob(?string $date): string {
    if (!$date) return '';
    $p = explode('-', $date);
    return count($p) === 3 ? $p[2].'.'.$p[1].'.'.$p[0] : $date;
}

function ab_parse_dob(string $dob): ?string {
    $dob = trim($dob);
    if (!preg_match('/^(\d{2})\.(\d{2})\.(\d{4})$/', $dob, $m)) return null;
    if (!checkdate((int)$m[2], (int)$m[1], (int)$m[3])) return null;
    return $m[3].'-'.$m[2].'-'.$m[1];
}
