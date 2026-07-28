<?php
/**
 * AJAX Referral Code Validation
 * 
 * Returns JSON response for real-time referral code validation
 */

require_once '../config/config.php';
require_once '../config/constants.php';
require_once '../config/autoload.php';
require_once '../includes/helpers.php';

header('Content-Type: application/json');

// Only accept POST requests
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['valid' => false, 'message' => 'Invalid request method']);
    exit;
}

// Get referral code from request
$code = isset($_POST['referral_code']) ? trim($_POST['referral_code']) : '';

if (empty($code)) {
    echo json_encode(['valid' => false, 'message' => 'Referral code is required']);
    exit;
}

// Normalize phone number format
$code = preg_replace('/[^0-9]/', '', $code); // Remove non-digits
if (strlen($code) === 13 && substr($code, 0, 3) === '234') {
    $code = '0' . substr($code, 3);
} elseif (strlen($code) === 14 && substr($code, 0, 4) === '234') {
    $code = '0' . substr($code, 4);
} elseif (strlen($code) === 10 && $code[0] !== '0') {
    $code = '0' . $code;
}

// Check if normalized code is valid length (10-11 digits)
if (strlen($code) < 10 || strlen($code) > 11) {
    echo json_encode(['valid' => false, 'message' => 'Invalid phone number format']);
    exit;
}

// Initialize Referral class and validate
$referral = new Referral();

if (!$referral->isEnabled()) {
    echo json_encode(['valid' => false, 'message' => 'Referral program is currently disabled']);
    exit;
}

$validation = $referral->validateCode($code);

if ($validation['valid']) {
    echo json_encode([
        'valid' => true,
        'message' => 'Valid referral code!',
        'referrer_name' => $validation['name']
    ]);
} else {
    echo json_encode([
        'valid' => false,
        'message' => 'Invalid referral code. Please check and try again.'
    ]);
}
