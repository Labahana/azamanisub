<?php
header('Content-Type: application/json');
require_once '../config/config.php';
require_once '../config/autoload.php';
require_once '../includes/helpers.php';

session_start();

if (!Auth::isAdmin()) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized.']);
    exit;
}

if (!Security::validateCsrfToken()) {
    echo json_encode(['success' => false, 'message' => 'Invalid security token.']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $data = [
        'id' => filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT),
        'airtime_discount' => filter_input(INPUT_POST, 'airtime_discount', FILTER_VALIDATE_FLOAT),
        'data_discount' => filter_input(INPUT_POST, 'data_discount', FILTER_VALIDATE_FLOAT),
        'status' => htmlspecialchars(trim($_POST['status'] ?? ''), ENT_QUOTES, 'UTF-8'),
    ];
    
    if (empty($data['id'])) {
        echo json_encode(['success' => false, 'message' => 'Invalid Network ID.']);
        exit;
    }

    $admin = new Admin();
    if ($admin->updateNetwork($data)) {
        $response = ['success' => true, 'message' => 'Network settings updated successfully.'];
    } else {
        $response = ['success' => false, 'message' => 'Failed to update network settings.'];
    }
} else {
    $response = ['success' => false, 'message' => 'Invalid request method.'];
}

echo json_encode($response);
exit;
