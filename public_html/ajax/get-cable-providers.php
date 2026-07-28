<?php
/**
 * Returns cable providers for user dropdown.
 * Uses the same query as admin (cable_providers table — no status column).
 */
header('Content-Type: application/json');

require_once '../config/config.php';
require_once '../config/constants.php';
require_once '../config/autoload.php';
require_once '../includes/helpers.php';

if (!Auth::isLoggedIn()) {
    echo json_encode(['success' => false, 'message' => 'Authentication required.']);
    exit;
}

try {
    $pdo = Database::getInstance()->getConnection();

    // Auto-seed defaults if table is empty (matches database.sql)
    $count = (int) $pdo->query('SELECT COUNT(*) FROM cable_providers')->fetchColumn();
    if ($count === 0) {
        $defaults = ['dstv', 'gotv', 'startimes', 'showmax'];
        $insert = $pdo->prepare('INSERT IGNORE INTO cable_providers (name) VALUES (?)');
        foreach ($defaults as $name) {
            $insert->execute([$name]);
        }
    }

    $stmt = $pdo->query('SELECT id, name FROM cable_providers ORDER BY name ASC');
    $providers = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $formatted = [];
    foreach ($providers as $row) {
        $formatted[] = [
            'id' => (int) $row['id'],
            'name' => $row['name'],
            'label' => strtoupper($row['name']),
        ];
    }

    echo json_encode([
        'success' => true,
        'providers' => $formatted,
        'count' => count($formatted),
    ]);
} catch (PDOException $e) {
    error_log('get-cable-providers: ' . $e->getMessage());
    echo json_encode([
        'success' => false,
        'message' => 'Could not load cable providers. Please contact support.',
    ]);
}
