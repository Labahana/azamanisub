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
    echo json_encode(['success' => false, 'message' => 'Authentication required.']);
    exit;
}

// --- CSRF Token Validation ---
if (!Security::validateCsrfToken()) {
    echo json_encode(['success' => false, 'message' => 'Invalid security token. Please refresh the page and try again.']);
    exit;
}

// --- Input Validation ---
$providerId = filter_input(INPUT_POST, 'provider_id', FILTER_VALIDATE_INT);
$smartcardNumber = filter_input(INPUT_POST, 'smartcard_number', FILTER_SANITIZE_STRING);

if (!$providerId || !$smartcardNumber) {
    echo json_encode(['success' => false, 'message' => 'Provider and smartcard number are required.']);
    exit;
}

// --- Verify Smartcard ---
$cable = new CableTV();
$result = $cable->verifySmartcard($providerId, $smartcardNumber);

$result['csrf_token'] = Security::generateCsrfToken();
echo json_encode($result);
exit;
