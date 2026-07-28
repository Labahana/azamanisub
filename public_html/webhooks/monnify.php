<?php
/**
 * Monnify Webhook Handler
 * Credits user wallet upon successful virtual account transfer.
 * 
 * Webhook URL: https://azamanisub.com.ng/webhooks/monnify.php
 * Configure this in your Monnify Dashboard > Settings > Webhook URL
 */

define('IS_WEBHOOK', true);

require_once '../config/config.php';
require_once '../config/autoload.php';
require_once '../includes/helpers.php';

// --- HELPER: Log webhook events ---
function webhookLog($message, $data = null) {
    $logDir = __DIR__ . '/../storage/logs';
    if (!is_dir($logDir)) @mkdir($logDir, 0755, true);
    $entry = '[' . date('Y-m-d H:i:s') . '] ' . $message;
    if ($data !== null) $entry .= ' | ' . (is_string($data) ? $data : json_encode($data));
    file_put_contents($logDir . '/webhook_monnify.log', $entry . PHP_EOL, FILE_APPEND);
}

// 1. Get Raw Input
$input = @file_get_contents("php://input");
$headers = getallheaders();

if (!$input) {
    webhookLog('REJECTED: No input received');
    http_response_code(400);
    exit('No input received');
}

webhookLog('RECEIVED', ['size' => strlen($input), 'ip' => $_SERVER['REMOTE_ADDR'] ?? 'unknown']);

$eventData = json_decode($input, true);

if (json_last_error() !== JSON_ERROR_NONE) {
    webhookLog('REJECTED: Invalid JSON', $input);
    http_response_code(400);
    exit('Invalid JSON');
}

// 2. Verify Signature (Monnify signs with HMAC-SHA512)
$signature = $headers['monnify-signature'] ?? $headers['Monnify-Signature'] ?? $headers['x-monnify-signature'] ?? '';

if (empty($signature)) {
    webhookLog('REJECTED: No signature header');
    http_response_code(401);
    exit('No signature');
}

// Fetch Monnify Secret Key from DB
$pdo = Database::getInstance()->getConnection();
$stmt = $pdo->prepare("SELECT secret_key FROM payment_gateways WHERE name = 'monnify'");
$stmt->execute();
$gateway = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$gateway || empty($gateway['secret_key'])) {
    webhookLog('ERROR: Monnify gateway not configured (no secret key)');
    http_response_code(500);
    exit('Monnify not configured');
}

$calculatedSignature = hash_hmac('sha512', $input, $gateway['secret_key']);

// Timing-safe comparison to prevent timing attacks
if (!hash_equals($calculatedSignature, $signature)) {
    webhookLog('REJECTED: Invalid signature', ['received' => substr($signature, 0, 20) . '...']);
    http_response_code(401);
    exit('Invalid signature');
}

webhookLog('VERIFIED: Signature valid');

// 3. Process Event
$eventType = $eventData['eventType'] ?? '';

if ($eventType === 'SUCCESSFUL_TRANSACTION') {
    $data = $eventData['eventData'] ?? [];
    
    $amountPaid         = floatval($data['amountPaid'] ?? 0);
    $paymentReference   = $data['paymentReference'] ?? '';
    $transactionRef     = $data['transactionReference'] ?? '';
    $customerEmail      = $data['customer']['email'] ?? '';
    $product            = $data['product'] ?? ''; // "WEB_SDK" or "RESERVED_ACCOUNT"

    if ($amountPaid <= 0 || empty($customerEmail)) {
        webhookLog('IGNORED: Invalid amount or missing email', $data);
        http_response_code(200);
        exit('Invalid data');
    }

    webhookLog('PROCESSING', ['amount' => $amountPaid, 'email' => $customerEmail, 'ref' => $transactionRef]);

    // Deduplication Check
    $checkStmt = $pdo->prepare("SELECT id FROM transactions WHERE reference = ? OR api_reference = ?");
    $checkStmt->execute([$transactionRef, $paymentReference]);
    if ($checkStmt->fetch()) {
        webhookLog('SKIPPED: Duplicate transaction', $transactionRef);
        http_response_code(200);
        exit('Already processed');
    }

    // Find User by email
    $userStmt = $pdo->prepare("SELECT id, balance FROM users WHERE email = ?");
    $userStmt->execute([$customerEmail]);
    $user = $userStmt->fetch(PDO::FETCH_ASSOC);

    if (!$user) {
        webhookLog('ERROR: User not found', $customerEmail);
        http_response_code(200); // Acknowledge to prevent retries
        exit('User not found');
    }

    try {
        $pdo->beginTransaction();

        $newBalance = $user['balance'] + $amountPaid;
        
        // Credit wallet
        $pdo->prepare("UPDATE users SET balance = balance + ? WHERE id = ?")
            ->execute([$amountPaid, $user['id']]);

        // Create transaction record
        $pdo->prepare("INSERT INTO transactions (user_id, type, service, description, reference, api_reference, amount, balance_before, balance_after, status) 
                       VALUES (?, 'credit', 'wallet_funding', 'Wallet Funding via Monnify', ?, ?, ?, ?, ?, 'successful')")
            ->execute([$user['id'], $transactionRef, $paymentReference, $amountPaid, $user['balance'], $newBalance]);

        $pdo->commit();

        webhookLog('SUCCESS: Wallet credited', ['user_id' => $user['id'], 'amount' => $amountPaid, 'new_balance' => $newBalance]);

        // Send email notification (non-blocking)
        try {
            $mailer = new Mailer();
            if ($mailer->isEnabled()) {
                $userDetails = $pdo->prepare("SELECT first_name, email, balance FROM users WHERE id = ?");
                $userDetails->execute([$user['id']]);
                $userInfo = $userDetails->fetch(PDO::FETCH_ASSOC);
                
                if ($userInfo) {
                    $mailer->sendWalletFunded($userInfo['email'], $userInfo, $amountPaid, 'Monnify', $transactionRef);
                }
            }
        } catch (Exception $e) {
            webhookLog('EMAIL FAILED', $e->getMessage());
        }

        http_response_code(200);
        echo 'Wallet Credited';

    } catch (Exception $e) {
        $pdo->rollBack();
        webhookLog('DB ERROR', $e->getMessage());
        http_response_code(500);
        exit('Processing error');
    }

} else {
    // Other events (PENDING, FAILED, etc.) â€” acknowledge
    webhookLog('IGNORED: Event type ' . $eventType);
    http_response_code(200);
    exit('Event received');
}
