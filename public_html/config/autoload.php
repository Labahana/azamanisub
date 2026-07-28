<?php
/**
 * Class Autoloader
 *
 * Automatically loads class files when they are needed.
 */

// Prevent direct script access
defined('APP_RUNNING') or die('Direct access forbidden');

// Explicitly include the Security class as it's critical and contains static methods.
require_once __DIR__ . '/../includes/Security.php';

// Include Composer Autoloader
if (file_exists(__DIR__ . '/../vendor/autoload.php')) {
    require_once __DIR__ . '/../vendor/autoload.php';
}

spl_autoload_register(function ($className) {
    // Define the base directories for classes
    $directories = [
        '../classes/',
        '../includes/', // Core classes like Database can be here
    ];

    // Replace backslashes with forward slashes for namespace compatibility (future-proofing)
    $className = str_replace('\\', '/', $className);

    foreach ($directories as $directory) {
        $file = __DIR__ . '/' . $directory . $className . '.php';
        if (file_exists($file)) {
            require_once $file;
            return;
        }
    }
});
