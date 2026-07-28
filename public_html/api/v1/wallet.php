<?php
/**
 * Wallet Endpoint
 * GET  /api/v1/wallet      — Balance, virtual accounts, KYC status
 * POST /api/v1/wallet/kyc  — Submit BVN/NIN (see wallet-kyc.php)
 */

if (!defined('APP_RUNNING')) {
    exit('Direct access forbidden');
}

require_once __DIR__ . '/wallet-kyc.php';

function handleWallet($request, $api, $method = 'GET') {
    if ($method !== 'GET') {
        return ResellerAPI::error('Use GET for wallet details or POST /wallet/kyc for identity verification.', 'METHOD_NOT_ALLOWED', 405);
    }

    $user = $api->getUser();
    if (!$user) {
        return ResellerAPI::error('Authentication required', 'UNAUTHORIZED', 401);
    }

    $virtualAccount = (new Wallet())->getVirtualAccount((int) $user['id']);

    return ResellerAPI::success(
        'Wallet details retrieved',
        wallet_build_api_payload((int) $user['id'], $virtualAccount)
    );
}
