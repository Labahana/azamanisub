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

// --- Fetch Plans ---
$kirani = new Kirani();
$plans = $kirani->getPlans();

echo json_encode(['success' => true, 'plans' => $plans]);
exit;
