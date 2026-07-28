<?php
/**
 * PaymentPoint Webhook Handler
 * Credits user wallet upon successful payment.
 * 
 * Webhook URL: https://azamanisub.com.ng/webhooks/paymentpoint.php
 * Configure this in your PaymentPoint Dashboard > Webhook Settings
 * 
 * PaymentPoint sends:
 *   Header: Paymentpoint-Signature (HMAC-SHA256 of payload using secret key)
 *   Body: JSON with notification_status, transaction_id, amount_paid, 
 *         settlement_amount, transaction_status, customer.email, etc.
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
    file_put_contents($logDir . '/webhook_paymentpoint.log', $entry . PHP_EOL, FILE_APPEND);
}

// 1. Get Raw Input
$input = @file_get_contents("php://input");

if (!$input) {
    webhookLog('REJECTED: No input received');
    http_response_code(400);
    exit('No input');
}

webhookLog('RECEIVED', ['size' => strlen($input), 'ip' => $_SERVER['REMOTE_ADDR'] ?? 'unknown']);

// Log full payload for debugging
webhookLog('RAW_PAYLOAD', $input);

// 2. Signature Verification (HMAC-SHA256)
// PaymentPoint sends signature in "Paymentpoint-Signature" header
// PHP converts this to $_SERVER['HTTP_PAYMENTPOINT_SIGNATURE']
$signatureHeader = $_SERVER['HTTP_PAYMENTPOINT_SIGNATURE'] ?? '';

$pdo = Database::getInstance()->getConnection();
$stmt = $pdo->prepare("SELECT secret_key FROM payment_gateways WHERE name = 'paymentpoint'");
$stmt->execute();
$gateway = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$gateway || empty($gateway['secret_key'])) {
    webhookLog('ERROR: PaymentPoint gateway not configured (no secret key)');
    http_response_code(500);
    exit('Gateway not configured');
}

if (!empty($signatureHeader)) {
    // PaymentPoint uses HMAC-SHA256 per their documentation
    $calculatedSignature = hash_hmac('sha256', $input, $gateway['secret_key']);
    if (!hash_equals($calculatedSignature, $signatureHeader)) {
        webhookLog('REJECTED: Invalid signature', [
            'received' => substr($signatureHeader, 0, 20) . '...',
            'expected' => substr($calculatedSignature, 0, 20) . '...'
        ]);
        http_response_code(400);
        exit('Invalid signature');
    }
    webhookLog('VERIFIED: Signature valid');
} else {
    // Allow through but log warning â€” some PaymentPoint setups may not send signature
    webhookLog('WARNING: No Paymentpoint-Signature header â€” processing without verification');
}

// 3. Decode JSON Payload
$webhookData = json_decode($input, true);

if ($webhookData === null) {
    webhookLog('REJECTED: Invalid JSON');
    http_response_code(400);
    exit('Invalid JSON');
}

webhookLog('PARSED_PAYLOAD', $webhookData);

// 4. Extract fields per PaymentPoint documentation
$notificationStatus = $webhookData['notification_status'] ?? '';  // "payment_successful"
$transactionStatus  = $webhookData['transaction_status'] ?? '';   // "success"
$transactionId      = $webhookData['transaction_id'] ?? '';       // unique reference
$amountPaid         = floatval($webhookData['amount_paid'] ?? 0); // total paid
$settlementAmount   = floatval($webhookData['settlement_amount'] ?? 0); // after fees
$settlementFee      = floatval($webhookData['settlement_fee'] ?? 0);
$customerEmail      = $webhookData['customer']['email'] ?? '';
$customerName       = $webhookData['customer']['name'] ?? '';
$description        = $webhookData['description'] ?? '';
$timestamp          = $webhookData['timestamp'] ?? '';

webhookLog('EXTRACTED', [
    'notification_status' => $notificationStatus,
    'transaction_status'  => $transactionStatus,
    'transaction_id'      => $transactionId,
    'amount_paid'         => $amountPaid,
    'settlement_amount'   => $settlementAmount,
    'email'               => $customerEmail,
    'name'                => $customerName
]);

// 5. Validate required fields
if (empty($transactionId) || $amountPaid <= 0 || empty($customerEmail)) {
    webhookLog('REJECTED: Missing required fields');
    http_response_code(400);
    exit('Missing required data');
}

// 6. Check for successful payment
if ($transactionStatus !== 'success' && $notificationStatus !== 'payment_successful') {
    webhookLog('IGNORED: Non-success transaction', [
        'transaction_status'  => $transactionStatus,
        'notification_status' => $notificationStatus
    ]);
    http_response_code(200);
    exit('Event received');
}

// 7. Deduplication â€” prevent double-crediting
$check = $pdo->prepare("SELECT id FROM transactions WHERE reference = ?");
$check->execute([$transactionId]);
if ($check->fetch()) {
    webhookLog('SKIPPED: Duplicate transaction', $transactionId);
    http_response_code(200);
    exit('Duplicate');
}

// 8. Find User by email
$uStmt = $pdo->prepare("SELECT id, balance FROM users WHERE email = ?");
$uStmt->execute([$customerEmail]);
$user = $uStmt->fetch(PDO::FETCH_ASSOC);

if (!$user) {
    webhookLog('ERROR: User not found', $customerEmail);
    http_response_code(200); // Acknowledge to prevent retries
    exit('User not found');
}

// 9. Credit wallet
// Use settlement_amount (after fees) if available, otherwise use amount_paid
$creditAmount = $settlementAmount > 0 ? $settlementAmount : $amountPaid;

try {
    $pdo->beginTransaction();
    
    $newBalance = $user['balance'] + $creditAmount;
    
    $pdo->prepare("UPDATE users SET balance = balance + ? WHERE id = ?")
        ->execute([$creditAmount, $user['id']]);
    
    $pdo->prepare("INSERT INTO transactions (user_id, type, service, description, reference, amount, balance_before, balance_after, status) VALUES (?, 'credit', 'wallet_funding', ?, ?, ?, ?, ?, 'successful')")
        ->execute([
            $user['id'], 
            'Wallet Funding via PaymentPoint (₦' . number_format($amountPaid, 2) . ')',
            $transactionId, 
            $creditAmount, 
            $user['balance'], 
            $newBalance
        ]);
    
    $pdo->commit();

    webhookLog('SUCCESS: Wallet credited', [
        'user_id'     => $user['id'],
        'credited'    => $creditAmount,
        'fee'         => $settlementFee,
        'new_balance' => $newBalance
    ]);

    // Send email notification (non-blocking)
    try {
        $mailer = new Mailer();
        if ($mailer->isEnabled()) {
            $userInfo = $pdo->prepare("SELECT first_name, email, balance FROM users WHERE id = ?");
            $userInfo->execute([$user['id']]);
            $info = $userInfo->fetch(PDO::FETCH_ASSOC);
            if ($info) {
                $mailer->sendWalletFunded($info['email'], $info, $creditAmount, 'PaymentPoint', $transactionId);
            }
        }
    } catch (Exception $e) {
        webhookLog('EMAIL FAILED', $e->getMessage());
    }

    http_response_code(200);
    echo 'Webhook processed successfully.';

} catch (Exception $e) {
    $pdo->rollBack();
    webhookLog('DB ERROR', $e->getMessage());
    http_response_code(500);
    exit('Processing error');
}
