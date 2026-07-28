<?php
/**
 * Cable TV Endpoint
 * POST /api/v1/cable
 * 
 * Required: provider, smartcard_number, plan_id
 */

function handleCable($api, $request, $method) {
    if ($method !== 'POST') {
        return ResellerAPI::error('Method not allowed', 'METHOD_NOT_ALLOWED', 405);
    }
    
    // Validate required fields
    $provider = $request['provider'] ?? null;
    $smartcard = $request['smartcard_number'] ?? $request['iuc_number'] ?? null;
    $planId = $request['plan_id'] ?? null;
    
    if (!$provider || !$smartcard || !$planId) {
        return ResellerAPI::error('Missing required fields: provider, smartcard_number, plan_id', 'VALIDATION_ERROR');
    }
    
    // Get plan details
    $pdo = Database::getInstance()->getConnection();
    $stmt = $pdo->prepare("SELECT * FROM cable_plans WHERE id = ? AND status = 'active'");
    $stmt->execute([$planId]);
    $plan = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$plan) {
        return ResellerAPI::error('Invalid or inactive plan ID', 'INVALID_PLAN');
    }

    $providerStmt = $pdo->prepare(
        "SELECT p.name FROM cable_providers p
         JOIN cable_plans cp ON cp.provider_id = p.id
         WHERE cp.id = ? LIMIT 1"
    );
    $providerStmt->execute([$planId]);
    $planProvider = $providerStmt->fetch(PDO::FETCH_ASSOC);

    if ($planProvider && stripos($planProvider['name'], (string)$provider) === false) {
        return ResellerAPI::error('Plan does not belong to the selected provider', 'VALIDATION_ERROR');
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
    
    // Process cable purchase
    try {
        $cableService = new CableTV();
        $result = $cableService->purchase($user['id'], $planId, $smartcard, true);
        
        if ($result['success']) {
            $newBalance = $api->getBalance();
            return ResellerAPI::success('Cable subscription successful', [
                'reference' => $result['reference'] ?? null,
                'provider' => strtoupper($provider),
                'smartcard' => $smartcard,
                'plan' => $plan['name'],
                'amount' => $amount,
                'balance' => number_format($newBalance, 2, '.', '')
            ]);
        } else {
            return ResellerAPI::error($result['message'] ?? 'Cable subscription failed', 'PURCHASE_FAILED');
        }
    } catch (Exception $e) {
        error_log("API Cable Error: " . $e->getMessage());
        return ResellerAPI::error('Service temporarily unavailable', 'SERVICE_ERROR', 503);
    }
}
?>
