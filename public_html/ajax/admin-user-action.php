<?php
require_once '../config/config.php';
require_once '../config/constants.php';
require_once '../config/autoload.php';
require_once '../includes/helpers.php';

header('Content-Type: application/json');

if (!Auth::isAdmin()) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
    exit;
}

if (!Security::validateCsrfToken()) {
    echo json_encode(['success' => false, 'message' => 'Invalid security token']);
    exit;
}

$action = htmlspecialchars(trim($_POST['action'] ?? ''), ENT_QUOTES, 'UTF-8');
$user_id = filter_input(INPUT_POST, 'user_id', FILTER_VALIDATE_INT);

if (!$user_id) {
    echo json_encode(['success' => false, 'message' => 'Invalid User ID']);
    exit;
}

$admin = new Admin();

if ($action === 'fund') {
    $amount = filter_input(INPUT_POST, 'amount', FILTER_VALIDATE_FLOAT);
    $description = htmlspecialchars(trim($_POST['description'] ?? ''), ENT_QUOTES, 'UTF-8');
    
    if($amount <= 0) {
        echo json_encode(['success' => false, 'message' => 'Invalid amount']);
        exit;
    }
    
    if ($admin->creditUser($user_id, $amount, $description)) {
        echo json_encode(['success' => true, 'message' => 'User credited successfully']);
    } else {
        echo json_encode(['success' => false, 'message' => 'Failed to credit user']);
    }

} elseif ($action === 'debit') {
    $amount = filter_input(INPUT_POST, 'amount', FILTER_VALIDATE_FLOAT);
    $description = htmlspecialchars(trim($_POST['description'] ?? ''), ENT_QUOTES, 'UTF-8');
    
    if($amount <= 0) {
        echo json_encode(['success' => false, 'message' => 'Invalid amount']);
        exit;
    }
    
    if ($admin->debitUser($user_id, $amount, $description)) {
        echo json_encode(['success' => true, 'message' => 'User debited successfully']);
    } else {
        echo json_encode(['success' => false, 'message' => 'Failed to debit user']);
    }

} elseif ($action === 'status') {
    $status = htmlspecialchars(trim($_POST['status'] ?? ''), ENT_QUOTES, 'UTF-8');
    if (!in_array($status, ['active', 'suspended', 'inactive'])) {
        echo json_encode(['success' => false, 'message' => 'Invalid status']);
        exit;
    }
    
    if ($admin->updateUserStatus($user_id, $status)) {
        // Send account status email notification
        try {
            $pdo = Database::getInstance()->getConnection();
            $stmt = $pdo->prepare("SELECT email, first_name FROM users WHERE id = ?");
            $stmt->execute([$user_id]);
            $user = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if ($user && !empty($user['email'])) {
                $mailer = new Mailer();
                if ($mailer->isEnabled()) {
                    $reason = ($status === 'suspended') ? 'Your account has been suspended by an administrator.' : '';
                    $mailer->sendAccountStatus($user['email'], $user['first_name'], $status, $reason);
                }
            }
        } catch (Exception $e) {
            error_log("Account status email failed: " . $e->getMessage());
        }
        
        echo json_encode(['success' => true, 'message' => 'User status updated']);
    } else {
        echo json_encode(['success' => false, 'message' => 'Failed to update status']);
    }

} elseif ($action === 'change_login') {
    $phone = trim($_POST['phone'] ?? '');
    $new_password = $_POST['new_password'] ?? '';

    // At least one field must be provided
    if (empty($phone) && empty($new_password)) {
        echo json_encode(['success' => false, 'message' => 'Please provide a phone number or password to update.']);
        exit;
    }

    $result = $admin->updateUserLoginDetails(
        $user_id,
        !empty($phone) ? $phone : null,
        !empty($new_password) ? $new_password : null
    );
    echo json_encode($result);

} else {
    echo json_encode(['success' => false, 'message' => 'Unknown action']);
}
