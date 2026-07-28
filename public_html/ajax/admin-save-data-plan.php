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

    // Find plan type name from ID
    $planTypes = $admin->getDataPlanTypes();
    $selectedTypeId = $_POST['plan_type_id'] ?? '';
    $selectedTypeName = 'Unknown';
    foreach ($planTypes as $pt) {
        if ($pt['id'] == $selectedTypeId) {
            $selectedTypeName = $pt['name'];
            break;
        }
    }

    $data = [
        'id' => $_POST['id'] ?? null,
        'network_id' => $_POST['network_id'] ?? '',
        'api_provider_id' => $_POST['api_provider_id'] ?? '',
        'name' => $_POST['name'] ?? '',
        'plan_type' => $selectedTypeName,
        'plan_type_id' => $selectedTypeId,
        'size' => $_POST['size'] ?? $_POST['name'] ?? '',
        'price' => $_POST['price'] ?? '',
        'api_price' => ($_POST['api_price'] ?? '') !== '' ? $_POST['api_price'] : ($_POST['price'] ?? ''),
        'api_plan_id' => $_POST['api_plan_id'] ?? '',
        'validity' => $_POST['validity'] ?? '',
        'status' => $_POST['status'] ?? 'active'
    ];

    if (empty($data['name']) || empty($data['price'])) {
        echo json_encode(['success' => false, 'message' => 'Plan name and price are required.']);
        exit;
    }

    $success = $is_editing ? $admin->updateDataPlan($data) : $admin->createDataPlan($data);

    if ($success) {
        echo json_encode([
            'success' => true,
            'message' => $is_editing ? 'Data plan updated successfully!' : 'Data plan created successfully!'
        ]);
    } else {
        echo json_encode(['success' => false, 'message' => 'Failed to save data plan. Please try again.']);
    }
} catch (Throwable $e) {
    echo json_encode(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
}
