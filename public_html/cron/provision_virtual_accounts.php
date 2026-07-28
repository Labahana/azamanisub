<?php
/**
 * Retry virtual account provisioning for users without a funding account.
 *
 * Schedule: every 15 minutes
 * */15 * * * * /usr/bin/php /path/to/public_html/cron/provision_virtual_accounts.php >> /path/to/storage/logs/cron_va_provision.log 2>&1
 */

define('APP_RUNNING', true);
define('IS_CRON', true);

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/autoload.php';

$logFile = STORAGE_PATH . 'logs/cron_va_provision.log';

function vaProvisionLog($message) {
    global $logFile;
    $entry = '[' . date('Y-m-d H:i:s') . '] ' . $message . PHP_EOL;
    file_put_contents($logFile, $entry, FILE_APPEND);
    echo $entry;
}

vaProvisionLog('=== Virtual account provision retry started ===');

$pdo = Database::getInstance()->getConnection();
$wallet = new Wallet();
$limit = 25;

$stmt = $pdo->prepare("
    SELECT id FROM users
    WHERE (virtual_account_number IS NULL OR virtual_account_number = '')
      AND status = 'active'
      AND created_at >= DATE_SUB(NOW(), INTERVAL 14 DAY)
    ORDER BY id ASC
    LIMIT ?
");
$stmt->bindValue(1, $limit, PDO::PARAM_INT);
$stmt->execute();
$userIds = $stmt->fetchAll(PDO::FETCH_COLUMN);

if ($userIds === []) {
    vaProvisionLog('No users pending virtual account provisioning.');
    vaProvisionLog('=== Complete ===');
    exit(0);
}

$created = 0;
$failed = 0;

foreach ($userIds as $userId) {
    $userId = (int) $userId;
    $result = $wallet->provisionVirtualAccount($userId);
    if (!empty($result['success']) && !empty($result['account_number'])) {
        $created++;
        vaProvisionLog("User {$userId}: account created ({$result['account_number']})");
    } else {
        $failed++;
        vaProvisionLog("User {$userId}: failed — " . ($result['message'] ?? 'unknown'));
    }
}

vaProvisionLog("Done. Created: {$created}, Failed: {$failed}");
vaProvisionLog('=== Complete ===');
