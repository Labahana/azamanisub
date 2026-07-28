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
    $mailer = new Mailer();
    $action = $_POST['action'] ?? '';

    if ($action === 'update_settings') {
        $data = [
            'smtp_host' => $_POST['smtp_host'] ?? '',
            'smtp_port' => (int)($_POST['smtp_port'] ?? 587),
            'smtp_username' => $_POST['smtp_username'] ?? '',
            'smtp_password' => $_POST['smtp_password'] ?? '',
            'smtp_encryption' => $_POST['smtp_encryption'] ?? 'tls',
            'from_email' => $_POST['from_email'] ?? '',
            'from_name' => $_POST['from_name'] ?? '',
            'reply_to_email' => $_POST['reply_to_email'] ?? '',
            'emails_enabled' => isset($_POST['emails_enabled']) ? 1 : 0
        ];

        if ($mailer->updateSettings($data)) {
            echo json_encode(['success' => true, 'message' => 'Email settings updated successfully!']);
        } else {
            echo json_encode(['success' => false, 'message' => 'Failed to update email settings.']);
        }
    } elseif ($action === 'test_connection') {
        $result = $mailer->testConnection();
        echo json_encode(['success' => $result['success'], 'message' => $result['message']]);
    } elseif ($action === 'send_test_email') {
        $testEmail = trim($_POST['test_email'] ?? '');
        $result = $mailer->sendTestEmail($testEmail);
        echo json_encode(['success' => $result['success'], 'message' => $result['message']]);
    } else {
        echo json_encode(['success' => false, 'message' => 'Invalid action.']);
    }
} catch (Throwable $e) {
    echo json_encode(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
}
