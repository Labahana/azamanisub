<?php
/**
 * Kirani Internet Endpoint
 * POST /api/v1/kirani
 *
 * Required: plan_id, account_number
 */

function handleKirani($api, $request, $method) {
    if ($method !== 'POST') {
        return ResellerAPI::error('Method not allowed', 'METHOD_NOT_ALLOWED', 405);
    }

    // Validate required fields
    $planId = $request['plan_id'] ?? null;
    $accountNumber = $request['account_number'] ?? null;

    if (!$planId || !$accountNumber) {
        return ResellerAPI::error('Missing required fields: plan_id, account_number', 'VALIDATION_ERROR');
    }

    // Get plan details
    $pdo = Database::getInstance()->getConnection();
    $stmt = $pdo->prepare("SELECT * FROM kirani_plans WHERE id = ? AND status = 'active'");
    $stmt->execute([$planId]);
    $plan = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$plan) {
        return ResellerAPI::error('Invalid or inactive plan ID', 'INVALID_PLAN');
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

    // Process Kirani purchase
    try {
        $kiraniService = new Kirani();
        $result = $kiraniService->purchase($user['id'], $planId, $accountNumber, true);

        if ($result['success']) {
            $newBalance = $api->getBalance();
            return ResellerAPI::success($result['message'] ?? 'Kirani purchase successful', [
                'reference' => $result['reference'] ?? null,
                'status' => $result['status'] ?? 'successful',
                'service' => 'KIRANI',
                'account_number' => $accountNumber,
                'plan' => $plan['name'],
                'data_amount' => $plan['data_amount'],
                'amount' => $amount,
                'balance' => number_format($newBalance, 2, '.', '')
            ]);
        } else {
            return ResellerAPI::error($result['message'] ?? 'Kirani subscription failed', 'PURCHASE_FAILED');
        }
    } catch (Exception $e) {
        error_log("API Kirani Error: " . $e->getMessage());
        return ResellerAPI::error('Service temporarily unavailable', 'SERVICE_ERROR', 503);
    }
}
?>
