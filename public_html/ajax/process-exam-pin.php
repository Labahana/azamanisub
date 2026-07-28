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
$providerId = filter_input(INPUT_POST, 'provider_id', FILTER_VALIDATE_INT);
$quantity = filter_input(INPUT_POST, 'quantity', FILTER_VALIDATE_INT);
$pin = $_POST['transaction_pin'] ?? '';

if (!$providerId || !$quantity || !$pin) {
    echo json_encode(['success' => false, 'message' => 'Please fill in all required fields.']);
    exit;
}

if ($quantity < 1 || $quantity > 10) {
    echo json_encode(['success' => false, 'message' => 'Quantity must be between 1 and 10.']);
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
$exam = new ExamPins();
$result = $exam->purchase($userId, $providerId, $quantity);

if ($result['success']) {
    $auth->clearPinAttempts($userId);
}

$result['csrf_token'] = Security::generateCsrfToken();
echo json_encode($result);
exit;
