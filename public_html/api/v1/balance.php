<?php
/**
 * Balance Endpoint
 * GET /api/v1/balance
 */

function handleBalance($api, $request, $method) {
    if ($method !== 'GET') {
        return ResellerAPI::error('Method not allowed', 'METHOD_NOT_ALLOWED', 405);
    }
    
    $user = $api->getUser();
    $pdo = Database::getInstance()->getConnection();
    $stmt = $pdo->prepare("SELECT balance, referral_earnings FROM users WHERE id = ?");
    $stmt->execute([$user['id']]);
    $wallet = $stmt->fetch(PDO::FETCH_ASSOC);
    
    return ResellerAPI::success('Balance retrieved successfully', [
        'balance' => number_format((float) ($wallet['balance'] ?? 0), 2, '.', ''),
        'referral_earnings' => number_format((float) ($wallet['referral_earnings'] ?? 0), 2, '.', ''),
        'currency' => 'NGN',
        'user' => $user['first_name'] . ' ' . $user['last_name']
    ]);
}
?>
