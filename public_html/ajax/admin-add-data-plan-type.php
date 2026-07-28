<?php
require_once '../config/config.php';
require_once '../config/constants.php';
require_once '../config/autoload.php';
require_once '../includes/helpers.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request method.']);
    exit;
}

// Basic Admin Auth Check (Should be more robust in production)
session_start();
if (!isset($_SESSION['admin_id'])) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized.']);
    exit;
}

if (!Security::validateCsrfToken()) {
    echo json_encode(['success' => false, 'message' => 'Invalid security token.']);
    exit;
}

$name = $_POST['name'] ?? '';
$network_id = $_POST['network_id'] ?? '';
$description = $_POST['description'] ?? '';

if (empty($name) || empty($network_id)) {
    echo json_encode(['success' => false, 'message' => 'Name and Network are required.']);
    exit;
}

try {
    $pdo = Database::getInstance()->getConnection();
    $stmt = $pdo->prepare("INSERT INTO data_plan_types (name, network_id, description) VALUES (:name, :network_id, :description)");
    $stmt->execute([
        ':name' => $name,
        ':network_id' => $network_id,
        ':description' => $description
    ]);

    echo json_encode(['success' => true, 'message' => 'Data Plan Type added successfully!']);

} catch (PDOException $e) {
    echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
} catch (Throwable $e) {
    echo json_encode(['success' => false, 'message' => 'System error: ' . $e->getMessage()]);
}
?>
