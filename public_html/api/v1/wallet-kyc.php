<?php
/**
 * Wallet KYC Endpoint
 * POST /api/v1/wallet/kyc — Optionally submit BVN or NIN (required only for Monnify).
 */

if (!defined('APP_RUNNING')) {
    exit('Direct access forbidden');
}

function handleWalletKyc($request, $api, $method) {
    if ($method !== 'POST') {
        return ResellerAPI::error('Method not allowed', 'METHOD_NOT_ALLOWED', 405);
    }

    $user = $api->getUser();
    if (!$user) {
        return ResellerAPI::error('Authentication required', 'UNAUTHORIZED', 401);
    }

    $consent = $request['consent'] ?? false;
    if (!$consent && $consent !== '1' && $consent !== 1) {
        return ResellerAPI::error('You must confirm that the ID belongs to you.', 'CONSENT_REQUIRED', 422);
    }

    $idType = strtolower(trim((string) ($request['id_type'] ?? '')));
    $idNumber = sanitize_id_number($request['id_number'] ?? '');

    if (!in_array($idType, ['bvn', 'nin'], true)) {
        return ResellerAPI::error('Select either BVN or NIN.', 'INVALID_ID_TYPE', 422);
    }

    if (!preg_match('/^\d{11}$/', $idNumber)) {
        return ResellerAPI::error(strtoupper($idType) . ' must be exactly 11 digits.', 'INVALID_ID_NUMBER', 422);
    }

    $userId = (int) $user['id'];
    $gateway = new PaymentGateway();

    $save = $gateway->saveUserKyc($userId, $idType, $idNumber);
    if (!$save['success']) {
        return ResellerAPI::error($save['message'] ?? 'Could not save identity details.', 'KYC_SAVE_FAILED', 422);
    }

    $virtualAccount = (new Wallet())->getVirtualAccount($userId);
    $payload = wallet_build_api_payload($userId, $virtualAccount);

    if (empty($virtualAccount['success']) || empty($virtualAccount['account_number'])) {
        $code = (string) ($virtualAccount['code'] ?? '');
        if ($code === 'no_gateway' || !empty($virtualAccount['gateway_inactive'])) {
            return ResellerAPI::success(
                'Identity saved. Your funding account will be ready once the payment gateway is activated.',
                $payload
            );
        }

        return ResellerAPI::error(
            $virtualAccount['message'] ?? 'Identity saved but funding account could not be created.',
            $code !== '' ? strtoupper($code) : 'VA_CREATE_FAILED',
            422
        );
    }

    return ResellerAPI::success('Identity verified. Your funding account is ready.', $payload);
}

/**
 * @param array<string, mixed> $virtualAccount
 * @return array<string, mixed>
 */
function wallet_build_api_payload($userId, array $virtualAccount) {
    $pdo = Database::getInstance()->getConnection();
    $row = fetch_user_wallet_balance_row($pdo, (int) $userId);

    $userKyc = enrich_user_kyc($row) ?? [];

    $accounts = [];
    if (!empty($virtualAccount['account_number'])) {
        $allAccounts = $virtualAccount['all_accounts'] ?? [[
            'bank_name' => $virtualAccount['bank_name'] ?? '',
            'account_number' => $virtualAccount['account_number'],
            'account_name' => $virtualAccount['account_name'] ?? '',
        ]];

        foreach ($allAccounts as $acc) {
            $accounts[] = [
                'bank_name' => $acc['bank_name'],
                'account_number' => $acc['account_number'],
                'account_name' => $acc['account_name'],
            ];
        }
    }

    $code = (string) ($virtualAccount['code'] ?? '');
    $hasKyc = !empty($userKyc['has_kyc']);
    $hasVa = !empty($userKyc['has_virtual_account']);
    $gatewayInactive = !empty($virtualAccount['gateway_inactive']);

    return [
        'balance' => number_format((float) ($row['balance'] ?? 0), 2, '.', ''),
        'referral_earnings' => number_format((float) ($row['referral_earnings'] ?? 0), 2, '.', ''),
        'accounts' => $accounts,
        'kyc_required' => $code === 'kyc_required',
        'has_kyc' => $hasKyc,
        'has_virtual_account' => $hasVa,
        'kyc_pending' => $hasKyc && !$hasVa && ($code === 'no_gateway' || $gatewayInactive),
        'va_failed' => $code === 'va_failed',
        'gateway_inactive' => $gatewayInactive || $code === 'no_gateway',
        'kyc_id_type' => $userKyc['kyc_id_type'] ?? null,
        'kyc_submitted_at' => $row['kyc_submitted_at'] ?? null,
        'message' => $virtualAccount['message'] ?? null,
    ];
}
