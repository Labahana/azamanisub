<?php
/**
 * Profile Endpoint
 * GET /api/v1/profile
 */

function handleProfile($api, $request, $method) {
    $user = $api->getUser();
    
    if (!$user) {
        return ResellerAPI::error('User not found', 'NOT_FOUND', 404);
    }
    
    $pdo = Database::getInstance()->getConnection();

    if ($method === 'POST') {
        $action = $request['action'] ?? '';
        
        if ($action === 'change_password') {
            $oldPassword = $request['old_password'] ?? '';
            $newPassword = $request['new_password'] ?? '';
            
            if (!$oldPassword || !$newPassword) {
                return ResellerAPI::error('Old and new passwords are required', 'VALIDATION_ERROR', 400);
            }
            
            // Verify old password
            $stmt = $pdo->prepare("SELECT password FROM users WHERE id = ?");
            $stmt->execute([$user['id']]);
            $currentHash = $stmt->fetchColumn();
            
            if (!password_verify($oldPassword, $currentHash)) {
                return ResellerAPI::error('Current password is incorrect', 'INVALID_CREDENTIALS', 400);
            }
            
            // Update password
            $newHash = password_hash($newPassword, PASSWORD_DEFAULT);
            $update = $pdo->prepare("UPDATE users SET password = ? WHERE id = ?");
            $update->execute([$newHash, $user['id']]);
            
            return ResellerAPI::success('Password updated successfully');
            
        } elseif ($action === 'change_pin') {
            $password = $request['password'] ?? ''; // Require password to change PIN
            $newPin = $request['new_pin'] ?? '';
            
            if (!$password || !$newPin) {
                return ResellerAPI::error('Password and new PIN are required', 'VALIDATION_ERROR', 400);
            }
            
            if (!preg_match('/^\d{4}$/', $newPin)) {
                 return ResellerAPI::error('PIN must be 4 digits', 'VALIDATION_ERROR', 400);
            }
            
            // Verify password first
            $stmt = $pdo->prepare("SELECT password FROM users WHERE id = ?");
            $stmt->execute([$user['id']]);
            $currentHash = $stmt->fetchColumn();
            
            if (!password_verify($password, $currentHash)) {
                return ResellerAPI::error('Password is incorrect', 'INVALID_CREDENTIALS', 400);
            }
            
            // Update PIN (hashed, same as web update-security.php)
            $hashedPin = password_hash($newPin, PASSWORD_DEFAULT);
            $update = $pdo->prepare("UPDATE users SET transaction_pin = ? WHERE id = ?");
            $update->execute([$hashedPin, $user['id']]);
            
            return ResellerAPI::success('Transaction PIN updated successfully');

        } elseif ($action === 'delete_account') {
            $password = (string) ($request['password'] ?? '');
            $result = AccountDeletion::deleteWithPassword((int) $user['id'], $password);
            if (!$result['success']) {
                return ResellerAPI::error($result['message'], 'DELETE_FAILED', 400);
            }
            return ResellerAPI::success($result['message']);
        } else {
            return ResellerAPI::error('Invalid action', 'VALIDATION_ERROR', 400);
        }
    }
    
    // GET Request (Fetch Profile)
    if ($method !== 'GET') {
        return ResellerAPI::error('Method not allowed', 'METHOD_NOT_ALLOWED', 405);
    }
    
    // Refresh balance from DB to be sure
    $stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
    $stmt->execute([$user['id']]);
    $freshUser = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$freshUser) {
        return ResellerAPI::error('User account error', 'ACCOUNT_ERROR', 500);
    }

    return ResellerAPI::success('Profile retrieved successfully', [
        'id' => $freshUser['id'],
        'first_name' => $freshUser['first_name'],
        'last_name' => $freshUser['last_name'],
        'email' => $freshUser['email'],
        'phone' => $freshUser['phone'],
        'balance' => number_format($freshUser['balance'], 2, '.', ''),
        'referral_code' => $freshUser['referral_code'] ?? $freshUser['phone'],
        'referral_earnings' => number_format((float)($freshUser['referral_earnings'] ?? 0), 2, '.', ''),
        'role' => $freshUser['role'],
        'account_status' => $freshUser['status'],
        'reg_date' => $freshUser['created_at']
    ]);
}
?>
