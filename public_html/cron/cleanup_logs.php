<?php
/**
 * Log Cleanup Cron Job
 * 
 * Cleans up old logs to prevent storage bloat.
 * 
 * Recommended schedule: Daily at 3 AM
 * Cron: 0 3 * * * /usr/bin/php /path/to/public_html/cron/cleanup_logs.php >> /path/to/logs/cron_cleanup.log 2>&1
 */

define('APP_RUNNING', true);
define('IS_CRON', true);

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/autoload.php';

$logFile = STORAGE_PATH . 'logs/cron_cleanup.log';

function logMessage($message) {
    global $logFile;
    $entry = '[' . date('Y-m-d H:i:s') . '] ' . $message . PHP_EOL;
    file_put_contents($logFile, $entry, FILE_APPEND);
    echo $entry;
}

logMessage("=== Log Cleanup Started ===");

$pdo = Database::getInstance()->getConnection();
$deletedCount = 0;
$errors = 0;

// 1. Clean up old API request logs (keep 30 days)
try {
    $stmt = $pdo->prepare("DELETE FROM api_request_logs WHERE created_at < DATE_SUB(NOW(), INTERVAL 30 DAY)");
    $stmt->execute();
    $apiLogsDeleted = $stmt->rowCount();
    logMessage("Deleted $apiLogsDeleted old API request logs (>30 days)");
    $deletedCount += $apiLogsDeleted;
} catch (Exception $e) {
    logMessage("ERROR cleaning API logs: " . $e->getMessage());
    $errors++;
}

// 2. Clean up old admin activity logs (keep 90 days)
try {
    $stmt = $pdo->prepare("DELETE FROM admin_activity_log WHERE created_at < DATE_SUB(NOW(), INTERVAL 90 DAY)");
    $stmt->execute();
    $activityLogsDeleted = $stmt->rowCount();
    logMessage("Deleted $activityLogsDeleted old admin activity logs (>90 days)");
    $deletedCount += $activityLogsDeleted;
} catch (Exception $e) {
    logMessage("ERROR cleaning admin activity logs: " . $e->getMessage());
    $errors++;
}

// 3. Clean up old file logs (keep 14 days)
try {
    $logDirs = [
        STORAGE_PATH . 'logs/',
    ];
    
    $filesDeleted = 0;
    $cutoffTime = time() - (14 * 24 * 60 * 60); // 14 days
    
    foreach ($logDirs as $dir) {
        if (!is_dir($dir)) continue;
        
        $files = glob($dir . '*.log');
        foreach ($files as $file) {
            // Skip cron logs and recent files
            if (strpos(basename($file), 'cron_') === 0) continue;
            if (filemtime($file) > $cutoffTime) continue;
            
            if (@unlink($file)) {
                $filesDeleted++;
            }
        }
    }
    
    logMessage("Deleted $filesDeleted old log files (>14 days)");
} catch (Exception $e) {
    logMessage("ERROR cleaning file logs: " . $e->getMessage());
    $errors++;
}

// 4. Clean up old file logs (skip rate_limit dir — not used in this project)

// 5. Optimize tables after deletion
try {
    $pdo->query("OPTIMIZE TABLE api_request_logs");
    $pdo->query("OPTIMIZE TABLE admin_activity_log");
    logMessage("Database tables optimized");
} catch (Exception $e) {
    logMessage("WARNING: Table optimization failed: " . $e->getMessage());
}

logMessage("=== Cleanup Complete: $deletedCount records deleted, $errors errors ===");
