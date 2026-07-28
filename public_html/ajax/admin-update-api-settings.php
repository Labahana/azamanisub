<?php
header('Content-Type: application/json');
require_once '../config/config.php';
require_once '../config/autoload.php';
require_once '../includes/helpers.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!Auth::isAdmin()) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized.']);
    exit;
}

if (!Security::validateCsrfToken()) {
    echo json_encode(['success' => false, 'message' => 'Invalid security token. Please refresh the page and try again.']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $data = [
        'service_type'  => trim($_POST['service_type'] ?? ''),
        'provider_id'   => filter_input(INPUT_POST, 'provider_id', FILTER_VALIDATE_INT) ?: null,
        'provider_name' => trim($_POST['provider_name'] ?? ''),
        'base_url'      => trim($_POST['base_url'] ?? ''),
        'endpoint_path' => trim($_POST['endpoint_path'] ?? ''),
        'api_key'       => trim($_POST['api_key'] ?? ''),
        'api_secret'    => trim($_POST['api_secret'] ?? ''),
        'username'      => trim($_POST['username'] ?? ''),
        'status'        => trim($_POST['status'] ?? '') ?: 'active',
        'test_mode'     => filter_input(INPUT_POST, 'test_mode', FILTER_VALIDATE_INT) ?? 0,
    ];

    if (class_exists('ApiHandler')) {
        $data['api_key'] = ApiHandler::normalizeApiKey($data['api_key']);
    }
    
    // Auto-fetch from Provider if selected (only fill empty fields)
    if (!empty($data['provider_id'])) {
        try {
            $pdo = Database::getInstance()->getConnection();
            $stmt = $pdo->prepare("SELECT name, base_url, api_key FROM api_providers WHERE id = ?");
            $stmt->execute([$data['provider_id']]);
            $providerRow = $stmt->fetch(PDO::FETCH_ASSOC);
            if ($providerRow) {
                if ($data['base_url'] === '' && !empty($providerRow['base_url'])) {
                    $data['base_url'] = trim($providerRow['base_url']);
                }
                if ($data['api_key'] === '' && !empty($providerRow['api_key'])) {
                    $data['api_key'] = ApiHandler::normalizeApiKey($providerRow['api_key']);
                }
                if ($data['provider_name'] === '') {
                    $data['provider_name'] = $providerRow['name'];
                }
            }
        } catch (Exception $e) {
            error_log("API Settings - Provider lookup failed: " . $e->getMessage());
        }
    }
    
    // If provider_name is still empty, try to use a default
    if (empty($data['provider_name'])) {
        $data['provider_name'] = 'Manual';
    }
    
    // Basic validation
    if (empty($data['service_type'])) {
        echo json_encode(['success' => false, 'message' => 'Service Type is required.']);
        exit;
    }

    try {
        $admin = new Admin();
        $result = $admin->updateApiConfig($data);
        
        if ($result) {
            $response = ['success' => true, 'message' => 'API settings updated successfully.'];
        } else {
            // Try to get more info about why it failed
            $response = ['success' => false, 'message' => 'Failed to update API settings. Check error logs for details.'];
            error_log("API Settings update returned false for service: " . $data['service_type'] . " | Data: " . json_encode($data));
        }
    } catch (Exception $e) {
        $errorMsg = $e->getMessage();
        error_log("API Settings Exception: " . $errorMsg . " | Data: " . json_encode($data));
        $response = ['success' => false, 'message' => 'Database error: ' . $errorMsg];
    }
} else {
    $response = ['success' => false, 'message' => 'Invalid request method.'];
}

$response['csrf_token'] = Security::generateCsrfToken();
echo json_encode($response);
exit;

