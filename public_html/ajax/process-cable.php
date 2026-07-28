<?php
// Set header to return JSON
header('Content-Type: application/json');

// Initialize dependencies
require_once '../config/config.php';
require_once '../config/constants.php';
require_once '../config/autoload.php';
require_once '../includes/helpers.php';

// --- Authorization Check ---
if (!Auth::isLoggedIn()) {
    echo json_encode(['success' => false, 'message' => 'Authentication required. Please log in.']);
    exit;
}

// --- CSRF Token Validation ---
if (!Security::validateCsrfToken()) {
    echo json_encode(['success' => false, 'message' => 'Invalid security token. Please refresh the page and try again.']);
    exit;
}

// --- Request Method Check ---
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request method.']);
    exit;
}

// --- Input Validation ---
$userId = $_SESSION['user_id'];
$planId = filter_input(INPUT_POST, 'cable_plan_id', FILTER_VALIDATE_INT);
$smartcardNumber = filter_input(INPUT_POST, 'smartcard_number', FILTER_SANITIZE_STRING);
$pin = $_POST['transaction_pin'] ?? '';

if (!$planId || !$smartcardNumber || !$pin) {
    echo json_encode(['success' => false, 'message' => 'Please fill in all required fields.']);
    exit;
}

// --- PIN Verification ---
$auth = new Auth();
$currentUser = $auth->user();

// Check if account is locked
if ($currentUser['pin_locked_until'] && strtotime($currentUser['pin_locked_until']) > time()) {
    $remaining = strtotime($currentUser['pin_locked_until']) - time();
    echo json_encode(['success' => false, 'message' => 'Your account is locked. Please try again in ' . ceil($remaining/60) . ' minutes.']);
    exit;
}

if (!password_verify($pin, $currentUser['transaction_pin'])) {
    $response = $auth->handleFailedPinAttempt($userId);
    echo json_encode($response);
    exit;
}


// --- Process Purchase ---
$cable = new CableTV();
$result = $cable->purchase($userId, $planId, $smartcardNumber);

if ($result['success']) {
    $auth->clearPinAttempts($userId);
    
    // Send transaction receipt email
    if (!empty($currentUser['email'])) {
        try {
            $mailer = new Mailer();
            if ($mailer->isEnabled()) {
                $transaction = [
                    'service' => 'Cable TV',
                    'description' => 'Cable TV subscription for ' . $smartcardNumber,
                    'amount' => $result['amount'] ?? 0,
                    'reference' => $result['reference'] ?? 'N/A',
                    'balance_after' => $result['balance'] ?? 0
                ];
                $mailer->sendTransactionReceipt($currentUser['email'], $currentUser, $transaction);
            }
        } catch (Exception $e) {
            error_log("Transaction receipt email failed: " . $e->getMessage());
        }
    }
} else {
    // Send transaction failed email
    if (!empty($currentUser['email']) && isset($result['reference'])) {
        try {
            $mailer = new Mailer();
            if ($mailer->isEnabled()) {
                $transaction = [
                    'service' => 'Cable TV',
                    'amount' => $result['amount'] ?? 0,
                    'reference' => $result['reference'] ?? 'N/A'
                ];
                $mailer->sendTransactionFailed($currentUser['email'], $currentUser, $transaction, $result['message'] ?? 'Transaction failed');
            }
        } catch (Exception $e) {
            error_log("Transaction failed email failed: " . $e->getMessage());
        }
    }
}

$result['csrf_token'] = Security::generateCsrfToken();
echo json_encode($result);
exit;
