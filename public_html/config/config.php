<?php
/**
 * Main Configuration File
 *
 * Contains database credentials, site settings, and other core configurations.
 *
 * IMPORTANT: For security, it's recommended to move this file
 * outside the public_html directory in a real production environment.
 */

// Prevent direct script access
defined('APP_RUNNING') or define('APP_RUNNING', true);

// Start Session globally (skip for API requests â€” they use Bearer tokens)
if (!defined('IS_API') && session_status() === PHP_SESSION_NONE) {
    $isSecure = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (isset($_SERVER['SERVER_PORT']) && (int) $_SERVER['SERVER_PORT'] === 443);
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'secure' => $isSecure,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}
// --- DATABASE CONFIGURATION ---
// On cPanel, DB_HOST is usually 'localhost', and DB names and users
// are prefixed with your cPanel username (e.g., 'username_vtu').
define('DB_HOST', 'localhost');
define('DB_NAME', 'maiyadid_azamanisub'); // Replace with your actual database name
define('DB_USER', 'maiyadid_azamanisub');   // Replace with your actual database username
define('DB_PASS', 'g{#~tzJo=@,w[rI7');       // Replace with your actual database password
define('DB_CHARSET', 'utf8mb4');
// --- APPLICATION SETTINGS ---
define('SITE_NAME', 'azamanisub');

// Auto-detect BASE_URL: works on both localhost and production
// On production, set PRODUCTION_URL to your domain
define('PRODUCTION_URL', 'https://azamanisub.com.ng');

if (in_array($_SERVER['HTTP_HOST'] ?? '', ['localhost', '127.0.0.1'])) {
    // Local development â€” auto-detect from request
    $protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
    $scriptDir = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME']));
    // Walk up to find public_html root
    $publicRoot = $scriptDir;
    while (basename($publicRoot) !== 'public_html' && $publicRoot !== '/' && $publicRoot !== '') {
        $publicRoot = dirname($publicRoot);
    }
    define('BASE_URL', $protocol . '://' . $_SERVER['HTTP_HOST'] . $publicRoot);
} else {
    // Production server
    define('BASE_URL', PRODUCTION_URL);
}

define('SITE_URL', rtrim(BASE_URL, '/'));
define('APP_NAME', SITE_NAME);

// --- TIMEZONE ---
// Set to the timezone of your target audience
date_default_timezone_set('Africa/Lagos');

// --- ERROR REPORTING ---
// For production: Log errors to a file, don't display them to users
ini_set('display_errors', 0); // SECURE: Changed from 1 to 0
ini_set('log_errors', 1);
$appLogDir = __DIR__ . '/../storage/logs';
if (!is_dir($appLogDir)) {
    @mkdir($appLogDir, 0755, true);
}
ini_set('error_log', $appLogDir . '/php_errors.log');


// --- SECURITY ---
// A long, random string for various security purposes.
// Generate a new one for your application.
// --- SECURITY HEADERS (skip for API responses â€” CSP is meaningless for JSON) ---
if (!defined('IS_API')) {
    // Prevent Clickjacking
    header("X-Frame-Options: SAMEORIGIN");
    // Prevent MIME sniffing
    header("X-Content-Type-Options: nosniff");
    // XSS Protection (Legacy but good to have)
    header("X-XSS-Protection: 1; mode=block");
    // Referrer Policy
    header("Referrer-Policy: strict-origin-when-cross-origin");

    // --- CONTENT SECURITY POLICY (CSP) ---
    // Allow scripts/styles from self and trusted CDNs (Google Fonts, Iconify).
    // 'unsafe-inline' is allowed for now due to inline styles/scripts in the template.
    header("Content-Security-Policy: default-src 'self'; script-src 'self' 'unsafe-inline' https://api.iconify.design; style-src 'self' 'unsafe-inline' https://fonts.googleapis.com; font-src 'self' https://fonts.gstatic.com; img-src 'self' data: https://api.iconify.design; connect-src 'self' https://api.iconify.design; frame-ancestors 'self';");
}

// --- EMAIL CONFIGURATION (SMTP) ---
// These are fallback values. The Admin Panel settings (email_settings table) take precedence.
// define('SMTP_HOST', 'smtp.gmail.com');
// define('SMTP_PORT', 587);
// define('SMTP_USER', 'your_email@gmail.com');
// define('SMTP_PASS', 'your_app_password');
// define('SMTP_FROM_EMAIL', 'no-reply@azamanisub.com.ng');
// define('SMTP_FROM_NAME', SITE_NAME);

define('ENCRYPTION_KEY', 'def0000045f18c634b86e0868f51a4f02a061b9b662d08a543f8216c58905b76f1c4a0346a06a21815599c15d86d6dfc596041d871759604a1e94412f173b88b');
