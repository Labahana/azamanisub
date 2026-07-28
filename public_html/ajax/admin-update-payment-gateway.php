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
    $name = htmlspecialchars(trim($_POST['name'] ?? ''), ENT_QUOTES, 'UTF-8');
    $api_key = htmlspecialchars(trim($_POST['api_key'] ?? ''), ENT_QUOTES, 'UTF-8');
    $secret_key = htmlspecialchars(trim($_POST['secret_key'] ?? ''), ENT_QUOTES, 'UTF-8');
    $contract_code = htmlspecialchars(trim($_POST['contract_code'] ?? ''), ENT_QUOTES, 'UTF-8');
    $base_url = filter_input(INPUT_POST, 'base_url', FILTER_VALIDATE_URL);
    $status = htmlspecialchars(trim($_POST['status'] ?? ''), ENT_QUOTES, 'UTF-8'); // active/inactive

    if (!$name) {
        echo json_encode(['success' => false, 'message' => 'Gateway name required.']);
        exit;
    }

    // Update Logic
    try {
        $pdo = Database::getInstance()->getConnection();
        $stmt = $pdo->prepare("
            UPDATE payment_gateways 
            SET api_key = ?, secret_key = ?, contract_code = ?, base_url = ?, status = ?
            WHERE name = ?
        ");
        $result = $stmt->execute([$api_key, $secret_key, $contract_code, $base_url, $status, $name]);

        if ($result) {
             echo json_encode(['success' => true, 'message' => 'Settings updated successfully.']);
        } else {
             echo json_encode(['success' => false, 'message' => 'Database error.']);
        }

    } catch (Exception $e) {
         echo json_encode(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
    }
    exit;
}
?>
