<?php
/**
 * Data Endpoint
 * POST /api/v1/data
 * 
 * Required: network, phone, plan_id
 */

function handleData($api, $request, $method) {
    if ($method !== 'POST') {
        return ResellerAPI::error('Method not allowed', 'METHOD_NOT_ALLOWED', 405);
    }
    
    // Validate required fields (support both Rigasasub and internal naming)
    $network = $request['network'] ?? null;
    $phone = $request['phone'] ?? $request['mobile_number'] ?? null;
    $planId = $request['plan_id'] ?? $request['plan'] ?? null;
    $ported = $request['Ported_number'] ?? false; // Optional field from Rigasasub
    
    // Map Rigasasub network IDs to internal codes
    // 1=MTN, 2=Glo, 3=9mobile, 4=Airtel
    if (is_numeric($network)) {
        $networkMap = [
            1 => 'mtn',
            2 => 'glo',
            3 => '9mobile',
            4 => 'airtel'
        ];
        $network = $networkMap[(int)$network] ?? $network;
    }
    
    if (!$network || !$phone || !$planId) {
        return ResellerAPI::error('Missing required fields: network, phone (or mobile_number), plan_id (or plan)', 'VALIDATION_ERROR');
    }
    
    // Get plan details (with network name for prefix validation)
    $pdo = Database::getInstance()->getConnection();
    $stmt = $pdo->prepare(
        "SELECT dp.*, n.name AS network_name
         FROM data_plans dp
         JOIN networks n ON dp.network_id = n.id
         WHERE dp.id = ? AND dp.status = 'active'"
    );
    $stmt->execute([$planId]);
    $plan = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$plan) {
        return ResellerAPI::error('Invalid or inactive plan ID', 'INVALID_PLAN');
    }

    $phoneCheck = validate_purchase_phone($phone);
    if (!$phoneCheck['valid']) {
        return ResellerAPI::error($phoneCheck['message'], 'VALIDATION_ERROR');
    }
    $phone = $phoneCheck['normalized'];

    if ($network && normalize_network_key($network) !== normalize_network_key($plan['network_name'])) {
        return ResellerAPI::error(
            'Selected network does not match this data plan.',
            'VALIDATION_ERROR'
        );
    }
    
    $user = $api->getUser();
    $isReseller = ($user['role'] ?? 'user') === 'reseller';
    
    // Use API price ONLY if user is a reseller, otherwise standard price
    $amount = (float)(($isReseller && $plan['api_price'] > 0) ? $plan['api_price'] : $plan['price']);
    
    // PIN verification (mobile app users only)
    if ($api->isJwtAuth()) {
        $pin = $request['transaction_pin'] ?? $request['pin'] ?? '';
        $pinResult = $api->verifyTransactionPin($pin);
        if (!$pinResult['success']) {
            return ResellerAPI::error($pinResult['message'], 'INVALID_PIN', 403);
        }
    }
    
    // Check balance
    $balance = $api->getBalance();
    if ($balance < $amount) {
        return ResellerAPI::error('Insufficient balance', 'INSUFFICIENT_FUNDS');
    }
    
    // Process data purchase using existing Data class
    try {
        $dataService = new Data();
        $result = $dataService->purchase($user['id'], $planId, $phone, true);
        
        if ($result['success']) {
            $newBalance = $api->getBalance();
            return ResellerAPI::success('Data purchase successful', [
                'reference' => $result['reference'] ?? null,
                'network' => strtoupper($network),
                'phone' => $phone,
                'plan' => $plan['name'],
                'amount' => $amount,
                'balance' => number_format($newBalance, 2, '.', '')
            ]);
        } else {
            return ResellerAPI::error($result['message'] ?? 'Data purchase failed', 'PURCHASE_FAILED');
        }
    } catch (Exception $e) {
        error_log("API Data Error: " . $e->getMessage());
        return ResellerAPI::error('Service temporarily unavailable', 'SERVICE_ERROR', 503);
    }
}
?>
