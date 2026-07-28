<?php
/**
 * Database Backup Cron Job
 * 
 * Creates daily database backups.
 * 
 * Recommended schedule: Daily at 2 AM
 * Cron: 0 2 * * * /usr/bin/php /path/to/public_html/cron/backup.php >> /path/to/logs/cron_backup.log 2>&1
 */

define('APP_RUNNING', true);
define('IS_CRON', true);

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/autoload.php';

$logFile = STORAGE_PATH . 'logs/cron_backup.log';

function logMessage($message) {
    global $logFile;
    $entry = '[' . date('Y-m-d H:i:s') . '] ' . $message . PHP_EOL;
    file_put_contents($logFile, $entry, FILE_APPEND);
    echo $entry;
}

logMessage("=== Database Backup Started ===");

$backupDir = STORAGE_PATH . 'backups/';
if (!is_dir($backupDir)) {
    mkdir($backupDir, 0755, true);
}

$date = date('Y-m-d_H-i-s');
$backupFile = $backupDir . 'backup_' . $date . '.sql';
$dbName = DB_NAME;
$dbUser = DB_USER;
$dbPass = DB_PASS;
$dbHost = DB_HOST;

logMessage("Running backup command...");

// Try mysqldump first
$backupSuccess = false;
$mysqldump = shell_exec('which mysqldump');
if (!empty($mysqldump)) {
    // Create backup command (without 2>/dev/null so errors are visible)
    $command = sprintf(
        '%s -h%s -u%s -p%s %s --single-transaction --routines --triggers > %s 2>&1',
        escapeshellarg(trim($mysqldump)),
        escapeshellarg($dbHost),
        escapeshellarg($dbUser),
        escapeshellarg($dbPass),
        escapeshellarg($dbName),
        escapeshellarg($backupFile)
    );

    exec($command, $output, $returnCode);

    if ($returnCode === 0 && file_exists($backupFile) && filesize($backupFile) > 0) {
        $backupSuccess = true;
    } else {
        logMessage("WARNING: mysqldump failed (code $returnCode). Errors: " . implode(' ', $output));
        if (file_exists($backupFile)) {
            unlink($backupFile);
        }
    }
} else {
    logMessage("mysqldump not available, using PHP PDO fallback...");
}

// Fallback: Use PHP PDO to export database
if (!$backupSuccess) {
    logMessage("Using PHP PDO backup method...");
    try {
        $pdo = Database::getInstance()->getConnection();

        // Get all tables
        $tables = $pdo->query("SHOW TABLES")->fetchAll(PDO::FETCH_COLUMN);

        $sql = "-- Database Backup\n-- Generated: " . date('Y-m-d H:i:s') . "\n\n";

        foreach ($tables as $table) {
            // Drop and create table
            $createStmt = $pdo->query("SHOW CREATE TABLE `$table`")->fetch(PDO::FETCH_ASSOC);
            $sql .= "DROP TABLE IF EXISTS `$table`;\n" . $createStmt['Create Table'] . ";\n\n";

            // Get data
            $rows = $pdo->query("SELECT * FROM `$table`")->fetchAll(PDO::FETCH_ASSOC);
            if (!empty($rows)) {
                foreach ($rows as $row) {
                    $values = array_map(function($v) use ($pdo) {
                        return $v === null ? 'NULL' : $pdo->quote($v);
                    }, array_values($row));
                    $sql .= "INSERT INTO `$table` VALUES (" . implode(',', $values) . ");\n";
                }
                $sql .= "\n";
            }
        }

        file_put_contents($backupFile, $sql);
        $backupSuccess = file_exists($backupFile) && filesize($backupFile) > 0;
    } catch (Exception $e) {
        logMessage("ERROR: PHP PDO backup failed: " . $e->getMessage());
    }
}

if ($backupSuccess) {
    // Compress the backup
    $compressedFile = $backupFile . '.gz';
    $compressed = gzencode(file_get_contents($backupFile), 9);
    file_put_contents($compressedFile, $compressed);
    unlink($backupFile); // Remove uncompressed

    $fileSize = round(filesize($compressedFile) / 1024 / 1024, 2);
    logMessage("Backup successful: $compressedFile ($fileSize MB)");

    // Delete old backups (keep last 7 days)
    $files = glob($backupDir . 'backup_*.sql.gz');
    usort($files, function($a, $b) {
        return filemtime($b) - filemtime($a);
    });

    $deleted = 0;
    foreach (array_slice($files, 7) as $oldFile) {
        if (@unlink($oldFile)) {
            $deleted++;
        }
    }

    if ($deleted > 0) {
        logMessage("Deleted $deleted old backup files");
    }

    logMessage("=== Database Backup Complete ===");
    exit(0);
} else {
    logMessage("ERROR: All backup methods failed");
    logMessage("=== Database Backup Failed ===");
    exit(1);
}
