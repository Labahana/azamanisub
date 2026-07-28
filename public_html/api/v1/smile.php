<?php
/**
 * Smile Internet Endpoint
 * POST /api/v1/smile
 *
 * Bundle: plan_id, account_number, account_type (optional)
 * Airtime: amount, account_number, account_type (optional), purchase_type=airtime
 */

function handleSmile($api, $request, $method) {
    if ($method !== 'POST') {
        return ResellerAPI::error('Method not allowed', 'METHOD_NOT_ALLOWED', 405);
    }

    $accountNumber = $request['account_number'] ?? $request['number'] ?? null;
    $accountType = $request['account_type'] ?? 'phone_number';
    $purchaseType = strtolower(trim((string) ($request['purchase_type'] ?? '')));

    if (!$accountNumber) {
        return ResellerAPI::error('Missing required field: account_number', 'VALIDATION_ERROR');
    }

    $isAirtime = $purchaseType === 'airtime'
        || (isset($request['amount']) && empty($request['plan_id']));

    $user = $api->getUser();

    if ($api->isJwtAuth()) {
        $pin = $request['transaction_pin'] ?? $request['pin'] ?? '';
        $pinResult = $api->verifyTransactionPin($pin);
        if (!$pinResult['success']) {
            return ResellerAPI::error($pinResult['message'], 'INVALID_PIN', 403);
        }
    }

    $smileService = new Smile();

    try {
        if ($isAirtime) {
            $amount = isset($request['amount']) ? (float) $request['amount'] : 0;
            if ($amount <= 0) {
                return ResellerAPI::error('Missing or invalid amount for Smile airtime', 'VALIDATION_ERROR');
            }

            $balance = $api->getBalance();
            if ($balance < $amount) {
                return ResellerAPI::error('Insufficient balance', 'INSUFFICIENT_FUNDS');
            }

            $result = $smileService->purchaseAirtime($user['id'], $amount, $accountNumber, true, $accountType);
            $responsePlan = 'Smile Airtime ₦' . number_format($amount, 0);
            $responseDataAmount = '₦' . number_format($amount, 0);
        } else {
            $planId = $request['plan_id'] ?? null;
            if (!$planId) {
                return ResellerAPI::error('Missing required fields: plan_id, account_number', 'VALIDATION_ERROR');
            }

            $pdo = Database::getInstance()->getConnection();
            $stmt = $pdo->prepare('SELECT * FROM smile_plans WHERE id = ? AND status = \'active\'');
            $stmt->execute([$planId]);
            $plan = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$plan) {
                return ResellerAPI::error('Invalid or inactive plan ID', 'INVALID_PLAN');
            }

            $isReseller = ($user['role'] ?? 'user') === 'reseller';
            $amount = (float) (($isReseller && ($plan['api_price'] ?? 0) > 0) ? $plan['api_price'] : $plan['price']);

            $balance = $api->getBalance();
            if ($balance < $amount) {
                return ResellerAPI::error('Insufficient balance', 'INSUFFICIENT_FUNDS');
            }

            $result = $smileService->purchase($user['id'], (int) $planId, $accountNumber, true, $accountType);
            $responsePlan = $plan['name'];
            $responseDataAmount = $plan['data_amount'];
        }

        if ($result['success']) {
            $newBalance = $api->getBalance();
            return ResellerAPI::success($result['message'] ?? 'Smile purchase successful', [
                'reference' => $result['reference'] ?? null,
                'status' => $result['status'] ?? 'successful',
                'service' => 'SMILE',
                'purchase_type' => $isAirtime ? 'airtime' : 'bundle',
                'account_number' => $accountNumber,
                'plan' => $responsePlan,
                'data_amount' => $responseDataAmount,
                'amount' => $result['amount'] ?? $amount,
                'balance' => number_format($newBalance, 2, '.', ''),
            ]);
        }

        return ResellerAPI::error($result['message'] ?? 'Smile subscription failed', 'PURCHASE_FAILED');
    } catch (Exception $e) {
        error_log('API Smile Error: ' . $e->getMessage());
        return ResellerAPI::error('Service temporarily unavailable', 'SERVICE_ERROR', 503);
    }
}
