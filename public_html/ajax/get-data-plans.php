<?php
// Set header to return JSON
header('Content-Type: application/json');

// Initialize dependencies
require_once '../config/config.php';
require_once '../config/constants.php';
require_once '../config/autoload.php';
require_once '../includes/helpers.php';

// --- Authorization Check ---
// Data plans are public information, so strict auth check is removed to prevent session issues
// if (!Auth::isLoggedIn()) {
//     echo json_encode(['success' => false, 'message' => 'Authentication required.']);
//     exit;
// }

// --- Input Validation ---
$networkId = filter_input(INPUT_GET, 'network_id', FILTER_VALIDATE_INT);
$planTypeId = filter_input(INPUT_GET, 'plan_type_id', FILTER_VALIDATE_INT);

if (!$networkId) {
    echo json_encode(['success' => false, 'message' => 'Invalid network selected.']);
    exit;
}

// --- Fetch Plans ---
try {
    $data = new Data();
    $plans = $data->getDataPlans($networkId, $planTypeId);
    
    // Check for JSON errors in data
    $json = json_encode(['success' => true, 'plans' => $plans]);
    if ($json === false) {
        error_log("JSON Encode Error: " . json_last_error_msg());
        echo json_encode(['success' => false, 'message' => 'Server error: Invalid data format.']);
        exit;
    }
    
    echo $json;
} catch (Exception $e) {
    error_log("API Error: " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Server error occurred.']);
}
exit;
