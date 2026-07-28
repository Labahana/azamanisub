<?php
/**
 * PIN Lock Reset Cron Job
 * 
 * Automatically unlocks accounts that were locked due to failed PIN attempts
 * after the lockout period (15 minutes) has expired.
 * 
 * Recommended schedule: Every 5 minutes
 * Cron: */5 * * * * /usr/bin/php /path/to/public_html/cron/pin_unlock.php >> /path/to/logs/cron_pin_unlock.log 2>&1
 */

define('APP_RUNNING', true);
define('IS_CRON', true);

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/autoload.php';

$logFile = STORAGE_PATH . 'logs/cron_pin_unlock.log';

function logMessage($message) {
    global $logFile;
    $entry = '[' . date('Y-m-d H:i:s') . '] ' . $message . PHP_EOL;
    file_put_contents($logFile, $entry, FILE_APPEND);
    echo $entry;
}

logMessage("=== PIN Lock Reset Started ===");

$pdo = Database::getInstance()->getConnection();

// Find users whose lockout has expired
$stmt = $pdo->prepare("
    SELECT id, email, pin_locked_until 
    FROM users 
    WHERE pin_locked_until IS NOT NULL 
    AND pin_locked_until <= NOW()
");
$stmt->execute();
$lockedUsers = $stmt->fetchAll(PDO::FETCH_ASSOC);

if (empty($lockedUsers)) {
    logMessage("No expired PIN locks found.");
    exit(0);
}

logMessage("Found " . count($lockedUsers) . " users with expired PIN locks.");

$unlocked = 0;
$errors = 0;

foreach ($lockedUsers as $user) {
    try {
        $update = $pdo->prepare("
            UPDATE users 
            SET pin_attempts = 0, 
                pin_locked_until = NULL 
            WHERE id = ?
        ");
        $update->execute([$user['id']]);
        
        logMessage("Unlocked user: {$user['email']}");
        $unlocked++;
    } catch (Exception $e) {
        logMessage("ERROR unlocking user {$user['email']}: " . $e->getMessage());
        $errors++;
    }
}

logMessage("=== PIN Lock Reset Complete: $unlocked unlocked, $errors errors ===");
