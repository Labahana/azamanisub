<?php
// Set header to return JSON
header('Content-Type: application/json');

// Initialize dependencies
require_once '../config/config.php';
require_once '../config/constants.php';
require_once '../config/autoload.php';
require_once '../includes/helpers.php';

// --- Authorization Check ---
if (!Auth::isLoggedIn()) {
    echo json_encode(['success' => false, 'message' => 'Authentication required.']);
    exit;
}

// --- CSRF Token Validation ---
if (!Security::validateCsrfToken()) {
    echo json_encode(['success' => false, 'message' => 'Invalid security token.']);
    exit;
}

// --- Request Method Check ---
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request method.']);
    exit;
}

$auth = new Auth();
$currentUser = $auth->user();
$userId = $_SESSION['user_id'];

$action = $_POST['action'] ?? '';

// Handle password change
if ($action === 'change_password') {
    $currentPassword = $_POST['current_password'] ?? '';
    $newPassword = $_POST['new_password'] ?? '';
    $confirmPassword = $_POST['confirm_new_password'] ?? '';
    
    if (empty($currentPassword) || empty($newPassword) || empty($confirmPassword)) {
        echo json_encode(['success' => false, 'message' => 'Please fill in all fields.']);
        exit;
    }
    
    if (!password_verify($currentPassword, $currentUser['password'])) {
        echo json_encode(['success' => false, 'message' => 'Current password is incorrect.']);
        exit;
    }
    
    if ($newPassword !== $confirmPassword) {
        echo json_encode(['success' => false, 'message' => 'New passwords do not match.']);
        exit;
    }
    
    if (strlen($newPassword) < 8) {
        echo json_encode(['success' => false, 'message' => 'Password must be at least 8 characters.']);
        exit;
    }
    
    $pdo = Database::getInstance()->getConnection();
    $hashedPassword = password_hash($newPassword, PASSWORD_DEFAULT);
    $stmt = $pdo->prepare("UPDATE users SET password = ? WHERE id = ?");
    
    if ($stmt->execute([$hashedPassword, $userId])) {
        echo json_encode(['success' => true, 'message' => 'Password changed successfully!', 'csrf_token' => Security::generateCsrfToken()]);
    } else {
        echo json_encode(['success' => false, 'message' => 'Failed to update password.']);
    }
    exit;
}

// Handle PIN change
if ($action === 'change_pin') {
    $password = $_POST['current_pin_password'] ?? '';
    $newPin = $_POST['new_pin'] ?? '';
    $confirmPin = $_POST['confirm_new_pin'] ?? '';
    
    if (empty($password) || empty($newPin) || empty($confirmPin)) {
        echo json_encode(['success' => false, 'message' => 'Please fill in all fields.']);
        exit;
    }
    
    if (!password_verify($password, $currentUser['password'])) {
        echo json_encode(['success' => false, 'message' => 'Password is incorrect.']);
        exit;
    }
    
    if ($newPin !== $confirmPin) {
        echo json_encode(['success' => false, 'message' => 'PINs do not match.']);
        exit;
    }
    
    if (!preg_match('/^\d{4}$/', $newPin)) {
        echo json_encode(['success' => false, 'message' => 'PIN must be exactly 4 digits.']);
        exit;
    }
    
    $pdo = Database::getInstance()->getConnection();
    $hashedPin = password_hash($newPin, PASSWORD_DEFAULT);
    $stmt = $pdo->prepare("UPDATE users SET transaction_pin = ? WHERE id = ?");
    
    if ($stmt->execute([$hashedPin, $userId])) {
        // Send PIN changed email notification
        if (!empty($currentUser['email'])) {
            try {
                $mailer = new Mailer();
                if ($mailer->isEnabled()) {
                    $mailer->sendPinChanged($currentUser['email'], $currentUser['first_name']);
                }
            } catch (Exception $e) {
                error_log("PIN changed email failed: " . $e->getMessage());
            }
        }
        
        echo json_encode(['success' => true, 'message' => 'Transaction PIN changed successfully!', 'csrf_token' => Security::generateCsrfToken()]);
    } else {
        echo json_encode(['success' => false, 'message' => 'Failed to update PIN.']);
    }
    exit;
}

echo json_encode(['success' => false, 'message' => 'Invalid action.']);
