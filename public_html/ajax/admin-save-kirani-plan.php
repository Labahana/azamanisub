<?php
header('Content-Type: application/json');
require_once '../config/config.php';
require_once '../config/constants.php';
require_once '../config/autoload.php';
require_once '../includes/helpers.php';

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

    // Ensure numeric values are properly cast
    $price = floatval($_POST['price'] ?? 0);
    $api_price = floatval($_POST['api_price'] ?? 0);
    
    $data = [
        'api_provider_id' => $_POST['api_provider_id'] ?? null,
        'name' => $_POST['name'] ?? '',
        'data_amount' => $_POST['data_amount'] ?? '',
        'validity' => $_POST['validity'] ?? '',
        'price' => $price,
        'api_price' => $api_price > 0 ? $api_price : $price,
        'api_plan_id' => $_POST['api_plan_id'] ?? '',
        'status' => $_POST['status'] ?? 'active'
    ];

    if (empty($data['name']) || empty($data['price'])) {
        echo json_encode(['success' => false, 'message' => 'Plan name and price are required.']);
        exit;
    }

    if ($is_editing) {
        $success = $admin->updateKiraniPlan(intval($_POST['id']), $data);
    } else {
        $success = $admin->addKiraniPlan($data);
    }

    if ($success) {
        echo json_encode([
            'success' => true,
            'message' => $is_editing ? 'Kirani plan updated successfully!' : 'Kirani plan created successfully!'
        ]);
    } else {
        echo json_encode(['success' => false, 'message' => 'Failed to save Kirani plan. Please try again.']);
    }
} catch (Throwable $e) {
    echo json_encode(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
}
