<?php
header('Content-Type: application/json');
require_once '../config/config.php';
require_once '../config/constants.php';
require_once '../config/autoload.php';
require_once '../includes/helpers.php';

session_start();

if (!Auth::isAdmin()) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized.']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request method.']);
    exit;
}

if (!Security::validateCsrfToken()) {
    echo json_encode(['success' => false, 'message' => 'Invalid security token.']);
    exit;
}

try {
    $admin = new Admin();
    $is_editing = !empty($_POST['id']);

    $data = [
        'id' => $_POST['id'] ?? null,
        'provider_id' => $_POST['provider_id'] ?? '',
        'api_provider_id' => $_POST['api_provider_id'] ?? '',
        'name' => $_POST['name'] ?? '',
        'price' => $_POST['price'] ?? '',
        'api_price' => ($_POST['api_price'] ?? '') !== '' ? $_POST['api_price'] : ($_POST['price'] ?? ''),
        'api_plan_id' => $_POST['api_plan_id'] ?? '',
        'status' => $_POST['status'] ?? 'active'
    ];

    if (empty($data['name']) || empty($data['price'])) {
        echo json_encode(['success' => false, 'message' => 'Plan name and price are required.']);
        exit;
    }

    $success = $is_editing ? $admin->updateCablePlan($data) : $admin->createCablePlan($data);

    if ($success) {
        echo json_encode([
            'success' => true,
            'message' => $is_editing ? 'Cable plan updated successfully!' : 'Cable plan created successfully!'
        ]);
    } else {
        echo json_encode(['success' => false, 'message' => 'Failed to save cable plan. Please try again.']);
    }
} catch (Throwable $e) {
    echo json_encode(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
}
