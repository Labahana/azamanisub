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
$discoId = filter_input(INPUT_POST, 'disco_id', FILTER_VALIDATE_INT);
$meterNumber = trim($_POST['meter_number'] ?? '');
$meterType = trim($_POST['meter_type'] ?? '') ?: 'prepaid';

if (!$discoId || !$meterNumber) {
    echo json_encode(['success' => false, 'message' => 'Distributor and meter number are required.']);
    exit;
}

// --- Verify Meter ---
$elec = new Electricity();
$result = $elec->verifyMeter($discoId, $meterNumber, $meterType);

$result['csrf_token'] = Security::generateCsrfToken();
echo json_encode($result);
exit;
