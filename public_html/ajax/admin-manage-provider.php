<?php
// Set header to return JSON
header('Content-Type: application/json');

// Start session first for auth checks
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Initialize dependencies
require_once '../config/config.php';
require_once '../config/constants.php';
require_once '../config/autoload.php';
require_once '../includes/helpers.php';

// --- Authorization Check (Admin Only) ---
if (!Auth::isAdmin()) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized access.']);
    exit;
}

// --- CSRF Token Validation ---
if (!Security::validateCsrfToken()) {
    echo json_encode(['success' => false, 'message' => 'Invalid security token.']);
    exit;
}

$action = htmlspecialchars(trim($_POST['action'] ?? ''), ENT_QUOTES, 'UTF-8');
$id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);

if (!$action || !$id) {
    echo json_encode(['success' => false, 'message' => 'Invalid request parameters.']);
    exit;
}

$provider = new ApiProvider();
$result = false;
$message = '';

try {
    switch ($action) {
        case 'update_provider':
            $name = htmlspecialchars(trim($_POST['name'] ?? ''), ENT_QUOTES, 'UTF-8');
            $base_url = filter_input(INPUT_POST, 'base_url', FILTER_VALIDATE_URL);
            $api_key = htmlspecialchars(trim($_POST['api_key'] ?? ''), ENT_QUOTES, 'UTF-8');
            $services = $_POST['services'] ?? [];
            
            if (!$name || !$base_url || empty($services)) {
                echo json_encode(['success' => false, 'message' => 'Name, Base URL, and at least one service are required.']);
                exit;
            }
            
            $result = $provider->update($id, $name, $base_url, $api_key, $services);
            $message = $result ? 'Provider updated successfully.' : 'Failed to update provider.';
            break;

        case 'change_status':
            $status = htmlspecialchars(trim($_POST['status'] ?? ''), ENT_QUOTES, 'UTF-8');
            if (!in_array($status, ['active', 'inactive'])) {
                echo json_encode(['success' => false, 'message' => 'Invalid status.']);
                exit;
            }
            
            $result = $provider->setStatus($id, $status);
            $message = $result ? 'Provider status updated.' : 'Failed to update status.';
            break;

        case 'delete_provider':
            $result = $provider->delete($id);
            $message = $result ? 'Provider deleted successfully.' : 'Failed to delete provider.';
            break;
            
        case 'get_provider':
             $data = $provider->getprovider($id);
             if ($data) {
                 // Decode services for frontend
                 $data['services'] = json_decode($data['supported_services'], true);
                 echo json_encode(['success' => true, 'data' => $data, 'csrf_token' => Security::generateCsrfToken()]);
                 exit;
             } else {
                 echo json_encode(['success' => false, 'message' => 'Provider not found.', 'csrf_token' => Security::generateCsrfToken()]);
                 exit;
             }
             break;

        default:
            echo json_encode(['success' => false, 'message' => 'Unknown action.']);
            exit;
    }

    echo json_encode([
        'success' => $result, 
        'message' => $message,
        'csrf_token' => Security::generateCsrfToken()
    ]);

} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => 'System error: ' . $e->getMessage()]);
}
?>
