<?php
/**
 * Electricity Endpoint
 * POST /api/v1/electricity
 * 
 * Required: disco, meter_number, amount, meter_type
 */

function handleElectricity($api, $request, $method) {
    if ($method !== 'POST') {
        return ResellerAPI::error('Method not allowed', 'METHOD_NOT_ALLOWED', 405);
    }
    
    // Validate required fields
    $disco = $request['disco'] ?? null;
    $meterNumber = $request['meter_number'] ?? null;
    $amount = $request['amount'] ?? null;
    $meterType = $request['meter_type'] ?? 'prepaid';
    
    if (!$disco || !$meterNumber || !$amount) {
        return ResellerAPI::error('Missing required fields: disco, meter_number, amount', 'VALIDATION_ERROR');
    }
    
    $amount = (float)$amount;
    if ($amount < 100 || $amount > 100000) {
        return ResellerAPI::error('Amount must be between ₦100 and ₦100,000', 'VALIDATION_ERROR');
    }
    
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
    
    $user = $api->getUser();
    
    // Look up the disco ID from code, name, or numeric id
    $pdo = Database::getInstance()->getConnection();
    $discoKey = strtolower(trim((string)$disco));
    $discoStmt = $pdo->prepare(
        "SELECT id FROM electricity_discos
         WHERE status = 'active'
         AND (LOWER(code) = ? OR LOWER(name) LIKE ? OR id = ?)
         LIMIT 1"
    );
    $discoStmt->execute([
        $discoKey,
        '%' . $discoKey . '%',
        is_numeric($disco) ? (int)$disco : 0,
    ]);
    $discoRecord = $discoStmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$discoRecord) {
        return ResellerAPI::error('Invalid or unavailable DISCO: ' . $disco, 'INVALID_DISCO');
    }
    
    // Process electricity purchase
    try {
        $electricityService = new Electricity();
        $result = $electricityService->purchase($user['id'], (int)$discoRecord['id'], $meterNumber, $amount, $meterType);
        
        if ($result['success']) {
            $newBalance = $api->getBalance();
            return ResellerAPI::success('Electricity purchase successful', [
                'reference' => $result['reference'] ?? null,
                'disco' => strtoupper($disco),
                'meter_number' => $meterNumber,
                'meter_type' => $meterType,
                'token' => $result['token'] ?? null,
                'units' => $result['units'] ?? null,
                'amount' => $amount,
                'balance' => number_format($newBalance, 2, '.', '')
            ]);
        } else {
            return ResellerAPI::error($result['message'] ?? 'Electricity purchase failed', 'PURCHASE_FAILED');
        }
    } catch (Exception $e) {
        error_log("API Electricity Error: " . $e->getMessage());
        return ResellerAPI::error('Service temporarily unavailable', 'SERVICE_ERROR', 503);
    }
}
?>
