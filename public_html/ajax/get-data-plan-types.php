<?php
header('Content-Type: application/json');

require_once '../config/config.php';
require_once '../config/constants.php';
require_once '../config/autoload.php';
require_once '../includes/helpers.php';

// Authentication check (Optional: Implement strict Auth::isLoggedIn() if needed)
// For now, public access to plan types is acceptable for the purchase page.

$network_id = $_GET['network_id'] ?? 0;

if (!$network_id) {
    echo json_encode(['success' => false, 'message' => 'Network ID required']);
    exit;
}

try {
    $pdo = Database::getInstance()->getConnection();
    // Fetch unique plan types for this network
    $stmt = $pdo->prepare("SELECT * FROM data_plan_types WHERE network_id = :network_id ORDER BY name ASC");
    $stmt->execute([':network_id' => $network_id]);
    $types = $stmt->fetchAll(PDO::FETCH_ASSOC);

    echo json_encode(['success' => true, 'types' => $types]);
} catch (PDOException $e) {
    echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
} catch (Throwable $e) {
    echo json_encode(['success' => false, 'message' => 'System error: ' . $e->getMessage()]);
}
?>
