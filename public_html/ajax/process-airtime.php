<?php
// Set header to return JSON
header('Content-Type: application/json');

// Start Session
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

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
$networkId = filter_input(INPUT_POST, 'network_id', FILTER_VALIDATE_INT);
$phone = filter_input(INPUT_POST, 'phone', FILTER_SANITIZE_STRING);
$amount = filter_input(INPUT_POST, 'amount', FILTER_VALIDATE_FLOAT);
$pin = $_POST['transaction_pin'] ?? '';

if (!$networkId || !$phone || !$amount || !$pin) {
    echo json_encode(['success' => false, 'message' => 'Please fill in all required fields.']);
    exit;
}

if ($amount < 50 || $amount > 10000) {
    echo json_encode(['success' => false, 'message' => 'Amount must be between ₦50 and ₦10,000.']);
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
$airtime = new Airtime();
$result = $airtime->purchase($userId, $networkId, $phone, $amount);

if ($result['success']) {
    $auth->clearPinAttempts($userId);
    
    // Send transaction receipt email
    if (!empty($currentUser['email'])) {
        try {
            $mailer = new Mailer();
            if ($mailer->isEnabled()) {
                $transaction = [
                    'service' => 'Airtime',
                    'description' => 'Airtime purchase for ' . $phone,
                    'amount' => $amount,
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
                    'service' => 'Airtime',
                    'amount' => $amount,
                    'reference' => $result['reference'] ?? 'N/A'
                ];
                $mailer->sendTransactionFailed($currentUser['email'], $currentUser, $transaction, $result['message'] ?? 'Transaction failed');
            }
        } catch (Exception $e) {
            error_log("Transaction failed email failed: " . $e->getMessage());
        }
    }
}

// Regenerate CSRF token and add it to the response
$result['csrf_token'] = Security::generateCsrfToken();

echo json_encode($result);
exit;
