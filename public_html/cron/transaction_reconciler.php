<?php
/**
 * Transaction Reconciler Cron Job
 *
 * Handles stuck pending transactions by checking their actual status
 * with the API provider. Only refunds after provider confirms failure
 * or after a safe timeout window.
 *
 * Recommended schedule: Every 5 minutes
 */

define('APP_RUNNING', true);
define('IS_CRON', true);

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/autoload.php';
require_once __DIR__ . '/../includes/helpers.php';

$logFile = STORAGE_PATH . 'logs/cron_transactions.log';

function logMessage($message) {
    global $logFile;
    $entry = '[' . date('Y-m-d H:i:s') . '] ' . $message . PHP_EOL;
    file_put_contents($logFile, $entry, FILE_APPEND);
    echo $entry;
}

logMessage("=== Transaction Reconciler Started ===");

$pdo = Database::getInstance()->getConnection();

// Find transactions stuck in pending for more than 2 minutes but less than 24 hours
$stmt = $pdo->prepare("
    SELECT * FROM transactions
    WHERE status = 'pending'
    AND created_at < DATE_SUB(NOW(), INTERVAL 2 MINUTE)
    AND created_at > DATE_SUB(NOW(), INTERVAL 24 HOUR)
    ORDER BY created_at ASC
    LIMIT 50
");
$stmt->execute();
$pendingTransactions = $stmt->fetchAll(PDO::FETCH_ASSOC);

if (empty($pendingTransactions)) {
    logMessage("No stuck pending transactions found.");
    exit(0);
}

logMessage("Found " . count($pendingTransactions) . " stuck pending transactions.");

$processed = 0;
$failed = 0;

foreach ($pendingTransactions as $txn) {
    try {
        // Check actual status with the provider
        $providerStatus = checkTransactionStatusWithProvider($txn);

        if ($providerStatus === 'successful') {
            // Provider confirmed success — update our record
            $update = $pdo->prepare("UPDATE transactions SET status = 'successful', updated_at = NOW() WHERE id = ?");
            $update->execute([$txn['id']]);
            logMessage("TXN {$txn['reference']}: Updated to SUCCESSFUL (confirmed by provider)");
            $processed++;

        } elseif ($providerStatus === 'failed') {
            // Provider confirmed failure — safe to refund
            $pdo->beginTransaction();

            $refund = $pdo->prepare("UPDATE users SET balance = balance + ? WHERE id = ?");
            $refund->execute([$txn['amount'], $txn['user_id']]);

            $update = $pdo->prepare("
                UPDATE transactions
                SET status = 'failed',
                    description = LEFT(CONCAT(description, ' [Auto-refunded: Provider confirmed failed]'), 200),
                    updated_at = NOW()
                WHERE id = ?
            ");
            $update->execute([$txn['id']]);

            $pdo->commit();
            logMessage("TXN {$txn['reference']}: FAILED — refunded user");
            $processed++;

        } elseif ($providerStatus === 'unknown') {
            // Provider doesn't know about this transaction OR is unreachable
            // ONLY refund if the transaction is older than 60 minutes
            // This is a SAFE fallback — if the provider actually succeeded,
            // the user would see it in their provider dashboard and we can investigate.
            $createdTime = strtotime($txn['created_at']);
            $ageMinutes = (time() - $createdTime) / 60;

            if ($ageMinutes > 60) {
                // After 60 minutes with no provider response, the request likely never reached them
                $pdo->beginTransaction();

                $refund = $pdo->prepare("UPDATE users SET balance = balance + ? WHERE id = ?");
                $refund->execute([$txn['amount'], $txn['user_id']]);

                $update = $pdo->prepare("
                    UPDATE transactions
                    SET status = 'failed',
                        description = LEFT(CONCAT(description, ' [Auto-refunded: No provider response after 60min]'), 200),
                        updated_at = NOW()
                    WHERE id = ?
                ");
                $update->execute([$txn['id']]);

                $pdo->commit();
                logMessage("TXN {$txn['reference']}: UNKNOWN after {$ageMinutes}min — refunded (request likely never reached provider)");
                $processed++;
            } else {
                // Still within safe window — give the provider more time
                logMessage("TXN {$txn['reference']}: UNKNOWN at {$ageMinutes}min — still waiting (will retry)");
            }

        } else {
            // Provider says "still processing" — leave it alone
            logMessage("TXN {$txn['reference']}: Still processing at provider");
        }

    } catch (Exception $e) {
        logMessage("ERROR processing TXN {$txn['reference']}: " . $e->getMessage());
        $failed++;
    }
}

logMessage("=== Reconciliation Complete: $processed processed, $failed failed ===");

/**
 * Check transaction status with the API provider.
 *
 * @param array $txn Transaction record from the database
 * @return string 'successful' | 'failed' | 'unknown' | 'pending'
 */
function checkTransactionStatusWithProvider($txn) {
    $pdo = Database::getInstance()->getConnection();
    $serviceType = $txn['type']; // 'airtime', 'data', 'cable_tv', 'electricity', 'exam_pin'

    // Map our service type to API config service_type
    $configMap = [
        'airtime'    => 'airtime',
        'data'       => 'data',
        'cable_tv'   => 'cable_tv',
        'electricity' => 'electricity',
        'exam_pin'   => 'exam_pins',
    ];

    $apiServiceType = $configMap[$serviceType] ?? null;
    if (!$apiServiceType) {
        logMessage("TXN {$txn['reference']}: Unknown service type '$serviceType' — cannot check provider");
        return 'unknown';
    }

    // Get the API config for this service
    $stmt = $pdo->prepare("SELECT * FROM api_service_configs WHERE service_type = ? AND status = 'active' LIMIT 1");
    $stmt->execute([$apiServiceType]);
    $apiConfig = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$apiConfig) {
        logMessage("TXN {$txn['reference']}: No active API config for '$apiServiceType'");
        return 'unknown';
    }

    // Build the status check URL
    // Most VTU APIs (including Smshika/Rigasa-style) support status check via:
    // POST to base_url with transaction reference
    // Or GET to base_url + '/status/' + reference

    $baseUrl = rtrim($apiConfig['base_url'], '/');
    $reference = $txn['reference'];
    $apiRef = $txn['api_reference']; // The provider's own reference if available

    // Try the provider's own API reference first (more reliable)
    $checkRef = $apiRef ?: $reference;

    // Method 1: Try status endpoint (common VTU pattern)
    $statusUrl = $baseUrl . '/status/' . $checkRef;
    $headers = ["Authorization: Token {$apiConfig['api_key']}"];

    logMessage("TXN {$txn['reference']}: Checking status at $statusUrl");

    $ch = curl_init($statusUrl);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
    curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, false);
    curl_setopt($ch, CURLOPT_TIMEOUT, 15);
    curl_setopt($ch, CURLOPT_USERAGENT, 'Mozilla/5.0 (compatible; VTU Reconciler/1.0)');
    curl_setopt($ch, CURLOPT_IPRESOLVE, CURL_IPRESOLVE_V4);

    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $curlError = curl_error($ch);
    curl_close($ch);

    if ($curlError) {
        logMessage("TXN {$txn['reference']}: Status check connection error: $curlError");
        return 'unknown';
    }

    if ($httpCode >= 200 && $httpCode < 300) {
        $data = json_decode($response, true);

        if ($data) {
            // Parse provider response
            $status = strtolower($data['data']['Status'] ?? $data['data']['status'] ?? $data['status'] ?? '');

            if (in_array($status, ['successful', 'success', 'completed', 'delivered'])) {
                return 'successful';
            }
            if (in_array($status, ['failed', 'error', 'cancelled', 'rejected'])) {
                return 'failed';
            }
            if (in_array($status, ['pending', 'processing', 'queued'])) {
                return 'pending';
            }

            logMessage("TXN {$txn['reference']}: Provider returned unknown status '$status'");
            return 'unknown';
        }
    }

    // Method 2: If status endpoint returned 404, try POST with reference
    if ($httpCode === 404 || $httpCode === 400) {
        return checkViaPost($baseUrl, $apiConfig, $checkRef, $txn);
    }

    logMessage("TXN {$txn['reference']}: Status check returned HTTP $httpCode");
    return 'unknown';
}

/**
 * Fallback: Check status via POST request (some providers use this pattern).
 */
function checkViaPost($baseUrl, $apiConfig, $checkRef, $txn) {
    $postUrl = $baseUrl . '/status';
    $headers = [
        "Authorization: Token {$apiConfig['api_key']}",
        "Content-Type: application/json"
    ];
    $payload = json_encode(['ref' => $checkRef, 'reference' => $checkRef]);

    $ch = curl_init($postUrl);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, $payload);
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
    curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, false);
    curl_setopt($ch, CURLOPT_TIMEOUT, 15);
    curl_setopt($ch, CURLOPT_USERAGENT, 'Mozilla/5.0 (compatible; VTU Reconciler/1.0)');
    curl_setopt($ch, CURLOPT_IPRESOLVE, CURL_IPRESOLVE_V4);

    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $curlError = curl_error($ch);
    curl_close($ch);

    if ($curlError) {
        logMessage("TXN {$txn['reference']}: POST status check error: $curlError");
        return 'unknown';
    }

    if ($httpCode >= 200 && $httpCode < 300) {
        $data = json_decode($response, true);
        if ($data) {
            $status = strtolower($data['data']['Status'] ?? $data['data']['status'] ?? $data['status'] ?? '');

            if (in_array($status, ['successful', 'success', 'completed', 'delivered'])) {
                return 'successful';
            }
            if (in_array($status, ['failed', 'error', 'cancelled', 'rejected'])) {
                return 'failed';
            }
            if (in_array($status, ['pending', 'processing', 'queued'])) {
                return 'pending';
            }
        }
    }

    return 'unknown';
}
