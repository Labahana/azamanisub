<?php
/**
 * Global Constants
 *
 * Defines constants for application paths and other fixed values.
 */

// Prevent direct script access
defined('APP_RUNNING') or die('Direct access forbidden');

// --- DIRECTORY PATHS ---
// The absolute path to the project root (public_html)
define('ROOT_PATH', __DIR__ . '/../');

// Paths to key directories
define('CONFIG_PATH', ROOT_PATH . 'config/');
define('INCLUDES_PATH', ROOT_PATH . 'includes/');
define('CLASSES_PATH', ROOT_PATH . 'classes/');
define('ASSETS_PATH', ROOT_PATH . 'assets/');
define('UPLOADS_PATH', ROOT_PATH . 'uploads/');
define('STORAGE_PATH', ROOT_PATH . 'storage/');

// --- URLS ---
// URLs to key directories
define('ASSETS_URL', BASE_URL . '/assets');
define('UPLOADS_URL', BASE_URL . '/uploads');

// --- SERVICE & TRANSACTION CONSTANTS ---
define('COMMISSION_WALLET', 'balance');
define('MAIN_WALLET', 'balance');

// --- STATUS CONSTANTS ---
define('STATUS_PENDING', 'pending');
define('STATUS_SUCCESSFUL', 'successful');
define('STATUS_FAILED', 'failed');
define('STATUS_REVERSED', 'reversed');

// --- USER ROLES / TIERS (for future expansion) ---
// In this system, all users are 'user' tier by default.
define('ROLE_USER', 1);
define('ROLE_AGENT', 2);
define('ROLE_ADMIN', 99);

// --- CURRENCY ---
define('CURRENCY', '₦');
