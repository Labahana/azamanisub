<?php
/**
 * API Login Endpoint
 * 
 * Exchanges user credentials (phone + password) for an API Key.
 * Used by mobile apps to authenticate users.
 */

if (!defined('APP_RUNNING')) {
    exit('Direct access forbidden');
}

function handleLogin($request) {
    global $api; 
    
    // Validate input
    $phone = $request['phone'] ?? null;
    $password = $request['password'] ?? null;
    
    if (!$phone || !$password) {
        return ResellerAPI::error('Phone and password are required', 'MISSING_CREDENTIALS', 400);
    }
    
    $pdo = Database::getInstance()->getConnection();
    
    // Find user by phone
    $stmt = $pdo->prepare("SELECT id, first_name, last_name, email, password, status, login_locked_until FROM users WHERE phone = ?");
    $stmt->execute([$phone]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$user) {
        // Generic error to prevent enumeration
        return ResellerAPI::error('Invalid phone number or password', 'INVALID_CREDENTIALS', 401);
    }
    
    // Check if account is locked
    if ($user['login_locked_until'] && strtotime($user['login_locked_until']) > time()) {
        return ResellerAPI::error('Account is temporarily locked. Try again later.', 'ACCOUNT_LOCKED', 403);
    }
    
    // Verify password
    if (!password_verify($password, $user['password'])) {
        // Log failed attempt (optional: implement lockout logic reuse from Auth class if needed)
        return ResellerAPI::error('Invalid phone number or password', 'INVALID_CREDENTIALS', 401);
    }
    
    if ($user['status'] !== 'active') {
        return ResellerAPI::error('Account is not active', 'ACCOUNT_SUSPENDED', 403);
    }
    
    // Fetch existing API Key
    $stmt = $pdo->prepare("SELECT api_key, secret_key FROM reseller_api_keys WHERE user_id = ? AND status = 'active' LIMIT 1");
    $stmt->execute([$user['id']]);
    $keyRecord = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($keyRecord) {
        // Return existing key
        return ResellerAPI::success('Login successful', [
            'api_key' => $keyRecord['api_key'],
            'user' => [
                'first_name' => $user['first_name'],
                'last_name' => $user['last_name'],
                'email' => $user['email']
            ]
        ]);
    } else {
        // Generate new API Key
        $newKey = ResellerAPI::generateApiKey($user['id'], 'Mobile App Key');
        if ($newKey['success']) {
            return ResellerAPI::success('Login successful', [
                'api_key' => $newKey['api_key'],
                'user' => [
                    'first_name' => $user['first_name'],
                    'last_name' => $user['last_name'],
                    'email' => $user['email']
                ]
            ]);
        } else {
            return ResellerAPI::error('Failed to generate API access', 'KEY_GENERATION_FAILED', 500);
        }
    }
}
