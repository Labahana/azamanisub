<?php
/**
 * Payvessel Webhook Handler
 * Credits user wallet upon successful virtual account transfer.
 * 
 * Webhook URL: https://azamanisub.com.ng/webhooks/payvessel.php
 * Configure this in your Payvessel Dashboard > API Settings > Webhook URL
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
    file_put_contents($logDir . '/webhook_payvessel.log', $entry . PHP_EOL, FILE_APPEND);
}

// 1. Get Raw Input
$input = @file_get_contents("php://input");
$headers = getallheaders();

if (!$input) {
    webhookLog('REJECTED: No input received');
    http_response_code(400);
    exit('No input');
}

webhookLog('RECEIVED', ['size' => strlen($input), 'ip' => $_SERVER['REMOTE_ADDR'] ?? 'unknown']);

$eventData = json_decode($input, true);

if (json_last_error() !== JSON_ERROR_NONE) {
    webhookLog('REJECTED: Invalid JSON');
    http_response_code(400);
    exit('Invalid JSON');
}

// 2. Signature Verification
// Payvessel sends signature in 'verif-hash' header
$signature = $headers['verif-hash'] ?? $headers['Verif-Hash'] ?? 
             $headers['x-payvessel-signature'] ?? $headers['X-Payvessel-Signature'] ?? '';

$pdo = Database::getInstance()->getConnection();
$stmt = $pdo->prepare("SELECT secret_key FROM payment_gateways WHERE name = 'payvessel'");
$stmt->execute();
$gateway = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$gateway || empty($gateway['secret_key'])) {
    webhookLog('ERROR: Payvessel gateway not configured');
    http_response_code(500);
    exit('Payvessel not configured');
}

if (empty($signature)) {
    webhookLog('REJECTED: No signature header');
    http_response_code(401);
    exit('No signature');
}

// Try SHA512 first, then SHA256
$validSig = hash_equals(hash_hmac('sha512', $input, $gateway['secret_key']), $signature)
         || hash_equals(hash_hmac('sha256', $input, $gateway['secret_key']), $signature);

if (!$validSig) {
    webhookLog('REJECTED: Invalid signature', ['received' => substr($signature, 0, 20) . '...']);
    http_response_code(401);
    exit('Invalid signature');
}

webhookLog('VERIFIED: Signature valid');

// 3. Parse Event Data â€” Payvessel has varying payload structures
$amount    = 0;
$email     = '';
$reference = '';
$success   = false;

// Pattern A: { order: { amount, reference }, customer: { email }, status }
if (isset($eventData['order']['amount'])) {
    $amount    = floatval($eventData['order']['amount']);
    $email     = $eventData['customer']['email'] ?? '';
    $reference = $eventData['order']['reference'] ?? '';
    $status    = $eventData['status'] ?? '';
    $success   = in_array($status, ['success', 'successful']);

// Pattern B: { amount, reference, customer: { email }, status }
} elseif (isset($eventData['amount']) && isset($eventData['reference'])) {
    $amount    = floatval($eventData['amount']);
    $email     = $eventData['customer']['email'] ?? $eventData['email'] ?? '';
    $reference = $eventData['reference'];
    $status    = $eventData['status'] ?? '';
    $success   = in_array($status, ['success', 'successful']);

// Pattern C: { data: { amount, reference, customer: { email } }, event }
} elseif (isset($eventData['data'])) {
    $d         = $eventData['data'];
    $amount    = floatval($d['amount'] ?? 0);
    $email     = $d['customer']['email'] ?? $d['email'] ?? '';
    $reference = $d['reference'] ?? '';
    $success   = ($eventData['event'] ?? '') === 'charge.success' || ($d['status'] ?? '') === 'success';
}

if (!$success) {
    webhookLog('IGNORED: Non-success event', $eventData);
    http_response_code(200);
    exit('Event received');
}

if ($amount <= 0 || empty($email) || empty($reference)) {
    webhookLog('IGNORED: Missing required fields', ['amount' => $amount, 'email' => $email, 'ref' => $reference]);
    http_response_code(200);
    exit('Invalid data');
}

webhookLog('PROCESSING', ['amount' => $amount, 'email' => $email, 'ref' => $reference]);

// Deduplication
$check = $pdo->prepare("SELECT id FROM transactions WHERE reference = ?");
$check->execute([$reference]);
if ($check->fetch()) {
    webhookLog('SKIPPED: Duplicate', $reference);
    http_response_code(200);
    exit('Duplicate');
}

// Find User
$uStmt = $pdo->prepare("SELECT id, balance FROM users WHERE email = ?");
$uStmt->execute([$email]);
$user = $uStmt->fetch(PDO::FETCH_ASSOC);

if (!$user) {
    webhookLog('ERROR: User not found', $email);
    http_response_code(200);
    exit('User not found');
}

try {
    $pdo->beginTransaction();
    
    $newBal = $user['balance'] + $amount;
    $pdo->prepare("UPDATE users SET balance = balance + ? WHERE id = ?")->execute([$amount, $user['id']]);
    
    $pdo->prepare("INSERT INTO transactions (user_id, type, service, description, reference, amount, balance_before, balance_after, status) VALUES (?, 'credit', 'wallet_funding', 'Wallet Funding via Payvessel', ?, ?, ?, ?, 'successful')")
        ->execute([$user['id'], $reference, $amount, $user['balance'], $newBal]);
    
    $pdo->commit();

    webhookLog('SUCCESS: Wallet credited', ['user_id' => $user['id'], 'amount' => $amount, 'new_balance' => $newBal]);

    // Send email notification
    try {
        $mailer = new Mailer();
        if ($mailer->isEnabled()) {
            $userInfo = $pdo->prepare("SELECT first_name, email, balance FROM users WHERE id = ?");
            $userInfo->execute([$user['id']]);
            $info = $userInfo->fetch(PDO::FETCH_ASSOC);
            if ($info) {
                $mailer->sendWalletFunded($info['email'], $info, $amount, 'Payvessel', $reference);
            }
        }
    } catch (Exception $e) {
        webhookLog('EMAIL FAILED', $e->getMessage());
    }

    http_response_code(200);
    echo 'Credited';

} catch (Exception $e) {
    $pdo->rollBack();
    webhookLog('DB ERROR', $e->getMessage());
    http_response_code(500);
    exit('Processing error');
}
