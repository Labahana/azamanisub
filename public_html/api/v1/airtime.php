<?php
/**
 * Airtime Endpoint
 * POST /api/v1/airtime
 * 
 * Required: network, phone, amount
 */

function handleAirtime($api, $request, $method) {
    if ($method !== 'POST') {
        return ResellerAPI::error('Method not allowed', 'METHOD_NOT_ALLOWED', 405);
    }
    
    // Validate required fields (support both Rigasasub and internal naming)
    $network = $request['network'] ?? null;
    $phone = $request['phone'] ?? $request['mobile_number'] ?? null;
    $amount = $request['amount'] ?? null;
    $ported = $request['Ported_number'] ?? false;
    
    // Map Rigasasub network IDs
    if (is_numeric($network)) {
        $networkMap = [
            1 => 'mtn',
            2 => 'glo',
            3 => '9mobile',
            4 => 'airtel'
        ];
        $network = $networkMap[(int)$network] ?? $network;
    }
    
    if (!$network || !$phone || !$amount) {
        return ResellerAPI::error('Missing required fields: network, phone (or mobile_number), amount', 'VALIDATION_ERROR');
    }
    
    // Validate amount
    $amount = (float)$amount;
    if ($amount < 50 || $amount > 50000) {
        return ResellerAPI::error('Amount must be between ₦50 and ₦50,000', 'VALIDATION_ERROR');
    }
    
    $phoneCheck = validate_purchase_phone($phone);
    if (!$phoneCheck['valid']) {
        return ResellerAPI::error($phoneCheck['message'], 'VALIDATION_ERROR');
    }
    $phone = $phoneCheck['normalized'];
    
    // Resolve network discount for balance check
    $pdo = Database::getInstance()->getConnection();
    if (is_numeric($network)) {
        $networkStmt = $pdo->prepare("SELECT airtime_discount FROM networks WHERE id = ? AND status = 'active'");
        $networkStmt->execute([(int) $network]);
    } else {
        $networkStmt = $pdo->prepare("SELECT airtime_discount FROM networks WHERE (LOWER(name) = ? OR LOWER(code) = ?) AND status = 'active' LIMIT 1");
        $networkKey = strtolower((string) $network);
        $networkStmt->execute([$networkKey, $networkKey]);
    }
    $networkRow = $networkStmt->fetch(PDO::FETCH_ASSOC);
    $discountPct = (float)($networkRow['airtime_discount'] ?? 0);
    $discountAmount = ($amount * $discountPct) / 100;
    $finalCost = $amount - $discountAmount;
    
    // PIN verification (mobile app users only)
    if ($api->isJwtAuth()) {
        $pin = $request['transaction_pin'] ?? $request['pin'] ?? '';
        $pinResult = $api->verifyTransactionPin($pin);
        if (!$pinResult['success']) {
            return ResellerAPI::error($pinResult['message'], 'INVALID_PIN', 403);
        }
    }
    
    // Check balance (against discounted amount)
    $balance = $api->getBalance();
    if ($balance < $finalCost) {
        return ResellerAPI::error('Insufficient balance', 'INSUFFICIENT_FUNDS');
    }
    
    $user = $api->getUser();
    
    // Process airtime purchase using existing Airtime class
    try {
        $airtimeService = new Airtime();
        // Pass network name directly (class now handles it) and set isApi=true
        $result = $airtimeService->purchase($user['id'], $network, $phone, $amount, true);
        
        if ($result['success']) {
            $newBalance = $api->getBalance();
            return ResellerAPI::success('Airtime purchase successful', [
                'reference' => $result['reference'] ?? null,
                'network' => strtoupper($network),
                'phone' => $phone,
                'amount' => $amount,
                'discount' => number_format($discountAmount, 2, '.', ''),
                'total' => number_format($finalCost, 2, '.', ''),
                'balance' => number_format($newBalance, 2, '.', '')
            ]);
        } else {
            return ResellerAPI::error($result['message'] ?? 'Airtime purchase failed', 'PURCHASE_FAILED');
        }
    } catch (Exception $e) {
        error_log("API Airtime Error: " . $e->getMessage());
        return ResellerAPI::error('Service temporarily unavailable', 'SERVICE_ERROR', 503);
    }
}
?>
