<?php
header('Content-Type: application/json');

require_once '../config/config.php';
require_once '../config/constants.php';
require_once '../config/autoload.php';
require_once '../includes/helpers.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!Auth::isAdmin()) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
    exit;
}

if (!Security::validateCsrfToken()) {
    echo json_encode(['success' => false, 'message' => 'Invalid security token. Please refresh the page.']);
    exit;
}

$action = trim($_POST['action'] ?? '');
$transactionId = filter_input(INPUT_POST, 'transaction_id', FILTER_VALIDATE_INT);
$adminNote = trim($_POST['admin_note'] ?? '');

if (!$transactionId) {
    echo json_encode(['success' => false, 'message' => 'Invalid order ID']);
    exit;
}

$admin = new Admin();

if ($action === 'success') {
    $result = $admin->completeManualOrder($transactionId, $adminNote);
} elseif ($action === 'failed') {
    $result = $admin->failAndRefundManualOrder($transactionId, $adminNote);
} else {
    echo json_encode(['success' => false, 'message' => 'Invalid action']);
    exit;
}

$result['csrf_token'] = Security::generateCsrfToken();
echo json_encode($result);
exit;
