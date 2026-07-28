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

// --- Input Validation ---
$providerId = filter_input(INPUT_GET, 'provider_id', FILTER_VALIDATE_INT);

if (!$providerId) {
    echo json_encode(['success' => false, 'message' => 'Invalid provider selected.']);
    exit;
}

// --- Fetch Plans ---
$cable = new CableTV();
$plans = $cable->getPlans($providerId);

echo json_encode(['success' => true, 'plans' => $plans]);
exit;
