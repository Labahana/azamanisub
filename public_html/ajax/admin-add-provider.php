<?php
// Set header to return JSON
header('Content-Type: application/json');

// Start session first for auth checks
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Initialize dependencies
require_once '../config/config.php';
require_once '../config/constants.php';
require_once '../config/autoload.php';
require_once '../includes/helpers.php';

// --- Authorization Check (Admin Only) ---
if (!Auth::isAdmin()) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized access.']);
    exit;
}

// --- CSRF Token Validation ---
if (!Security::validateCsrfToken()) {
    echo json_encode(['success' => false, 'message' => 'Invalid security token.']);
    exit;
}

// --- Input Validation ---
$name = htmlspecialchars(trim($_POST['name'] ?? ''), ENT_QUOTES, 'UTF-8');
$base_url = filter_input(INPUT_POST, 'base_url', FILTER_VALIDATE_URL);
$services = $_POST['services'] ?? []; // Array of checked values

if (!$name || !$base_url || empty($services)) {
    echo json_encode(['success' => false, 'message' => 'All fields are required.']);
    exit;
}

// --- Create Provider ---
try {
    $provider = new ApiProvider();
    $result = $provider->create($name, $base_url, $services);

    if ($result) {
        echo json_encode(['success' => true, 'message' => 'API Provider added successfully!', 'csrf_token' => Security::generateCsrfToken()]);
    } else {
        echo json_encode(['success' => false, 'message' => 'Failed to allow provider. Database error.']);
    }
} catch (Throwable $e) {
    echo json_encode(['success' => false, 'message' => 'System error: ' . $e->getMessage()]);
}
?>
