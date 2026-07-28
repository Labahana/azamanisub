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

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request method.']);
    exit;
}

$action = htmlspecialchars(trim($_POST['action'] ?? ''), ENT_QUOTES, 'UTF-8');
$pdo = Database::getInstance()->getConnection();
$admin = new Admin();

$response = ['success' => false, 'message' => 'Unknown action.'];

if ($action === 'change_password') {
    $currentPassword = $_POST['current_password'] ?? '';
    $newPassword = $_POST['new_password'] ?? '';
    $confirmPassword = $_POST['confirm_password'] ?? '';

    if (empty($currentPassword) || empty($newPassword) || empty($confirmPassword)) {
        $response = ['success' => false, 'message' => 'All fields are required.'];
    } elseif (strlen($newPassword) < 8) {
        $response = ['success' => false, 'message' => 'New password must be at least 8 characters.'];
    } elseif ($newPassword !== $confirmPassword) {
        $response = ['success' => false, 'message' => 'New passwords do not match.'];
    } else {
        $stmt = $pdo->prepare("SELECT password FROM admins WHERE id = ?");
        $stmt->execute([$_SESSION['admin_id']]);
        $adminRecord = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$adminRecord || !password_verify($currentPassword, $adminRecord['password'])) {
            $response = ['success' => false, 'message' => 'Current password is incorrect.'];
        } else {
            $hashedPassword = password_hash($newPassword, PASSWORD_DEFAULT);
            $updateStmt = $pdo->prepare("UPDATE admins SET password = ?, updated_at = NOW() WHERE id = ?");
            if ($updateStmt->execute([$hashedPassword, $_SESSION['admin_id']])) {
                $response = ['success' => true, 'message' => 'Password changed successfully!'];
                $admin->logActivity('Changed admin password');
            } else {
                $response = ['success' => false, 'message' => 'Failed to update password.'];
            }
        }
    }
} elseif ($action === 'change_email') {
    $newEmail = filter_var($_POST['new_email'] ?? '', FILTER_VALIDATE_EMAIL);
    $password = $_POST['verify_password'] ?? '';

    if (!$newEmail) {
        $response = ['success' => false, 'message' => 'Please enter a valid email address.'];
    } elseif (empty($password)) {
        $response = ['success' => false, 'message' => 'Password is required to change email.'];
    } else {
        $stmt = $pdo->prepare("SELECT password FROM admins WHERE id = ?");
        $stmt->execute([$_SESSION['admin_id']]);
        $adminRecord = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$adminRecord || !password_verify($password, $adminRecord['password'])) {
            $response = ['success' => false, 'message' => 'Password is incorrect.'];
        } else {
            $updateStmt = $pdo->prepare("UPDATE admins SET email = ?, updated_at = NOW() WHERE id = ?");
            if ($updateStmt->execute([$newEmail, $_SESSION['admin_id']])) {
                $response = ['success' => true, 'message' => 'Email changed successfully!'];
                $admin->logActivity('Changed admin email to ' . $newEmail);
            } else {
                $response = ['success' => false, 'message' => 'Failed to update email. It may already be in use.'];
            }
        }
    }
} elseif ($action === 'change_name') {
    $newName = htmlspecialchars(trim($_POST['new_name'] ?? ''), ENT_QUOTES, 'UTF-8');

    if (empty($newName)) {
        $response = ['success' => false, 'message' => 'Name cannot be empty.'];
    } else {
        $updateStmt = $pdo->prepare("UPDATE admins SET name = ?, updated_at = NOW() WHERE id = ?");
        if ($updateStmt->execute([$newName, $_SESSION['admin_id']])) {
            $response = ['success' => true, 'message' => 'Name updated successfully!'];
            $admin->logActivity('Changed admin name to ' . $newName);
        } else {
            $response = ['success' => false, 'message' => 'Failed to update name.'];
        }
    }
}

$response['csrf_token'] = Security::generateCsrfToken();
echo json_encode($response);
exit;
