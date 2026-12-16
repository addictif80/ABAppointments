<?php
/**
 * ABAppointments - Admin Router
 */
require_once __DIR__ . '/../core/App.php';

$page = $_GET['page'] ?? 'dashboard';

// Public pages (no auth needed)
$publicPages = ['login', 'google-callback'];

if (!in_array($page, $publicPages)) {
    Auth::requireAuth();
}

// Route to page
$allowedPages = [
    'login', 'dashboard', 'appointments', 'services', 'categories',
    'booking-options', 'providers', 'customers', 'settings', 'working-hours', 'holidays', 'day-exceptions',
    'deposits', 'email-templates', 'google-callback', 'profile', 'waitlist', 'reviews', 'tickets', 'urssaf', 'loyalty'
];

if (!in_array($page, $allowedPages)) {
    $page = 'dashboard';
}

// Block direct access to pages whose module has been disabled from Settings > Fonctionnalités
$pageFeatureMap = [
    'waitlist' => 'waitlist',
    'reviews' => 'reviews',
    'tickets' => 'tickets',
    'deposits' => 'deposits',
    'loyalty' => 'loyalty',
];
if (isset($pageFeatureMap[$page]) && !ab_feature_enabled($pageFeatureMap[$page])) {
    ab_flash('error', 'Cette fonctionnalité est désactivée. Activez-la dans Paramètres > Fonctionnalités.');
    ab_redirect(ab_url('admin/index.php?page=dashboard'));
}

// Block access to modules your role doesn't have permission for (configured in Paramètres > Rôles)
if (!in_array($page, $publicPages) && !ab_page_accessible($page)) {
    ab_flash('error', "Votre rôle n'a pas accès à ce module.");
    ab_redirect(ab_url('admin/index.php?page=dashboard'));
}

$pageFile = __DIR__ . '/pages/' . $page . '.php';
if (file_exists($pageFile)) {
    // Handle POST actions (skip CSRF for login which has its own handling)
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && !in_array($page, $publicPages)) {
        if (!isset($_POST['csrf_token']) || !Auth::verifyCsrf($_POST['csrf_token'])) {
            ab_flash('error', 'Token de sécurité invalide. Veuillez réessayer.');
            ab_redirect(ab_url('admin/index.php?page=' . $page));
        }
    }

    if ($page === 'login') {
        require $pageFile;
    } else {
        // Wrap in admin layout.
        // Start output buffering so that POST handlers inside the page file
        // can still call ab_redirect() even though the layout begins emitting
        // HTML before the page file is required. ab_redirect() clears the
        // buffer before sending the Location header.
        ob_start();
        $pageContent = $page;
        require __DIR__ . '/layout.php';
        ob_end_flush();
    }
} else {
    http_response_code(404);
    echo 'Page non trouvée';
}
