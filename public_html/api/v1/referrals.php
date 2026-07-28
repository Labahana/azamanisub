<?php
/**
 * Referral API handlers — used by api/v1/index.php router.
 */

if (!defined('APP_RUNNING')) {
    exit('Direct access forbidden');
}

function handleReferralsList($api, $request, $method) {
    if ($method !== 'GET') {
        return ResellerAPI::error('Method not allowed', 'METHOD_NOT_ALLOWED', 405);
    }

    $user = $api->getUser();
    if (!$user) {
        return ResellerAPI::error('Authentication required', 'UNAUTHORIZED', 401);
    }

    $referral = new Referral();
    $page = isset($request['page']) ? max(1, (int) $request['page']) : 1;
    $perPage = isset($request['per_page']) ? min(50, max(1, (int) $request['per_page'])) : 10;
    $data = $referral->getUserReferrals((int) $user['id'], $page, $perPage);

    return ResellerAPI::success('Referrals retrieved', $data);
}

function handleReferralsStats($api, $request, $method) {
    if ($method !== 'GET') {
        return ResellerAPI::error('Method not allowed', 'METHOD_NOT_ALLOWED', 405);
    }

    $user = $api->getUser();
    if (!$user) {
        return ResellerAPI::error('Authentication required', 'UNAUTHORIZED', 401);
    }

    $referral = new Referral();
    $stats = $referral->getUserStats((int) $user['id']);

    return ResellerAPI::success('Referral statistics retrieved', $stats);
}

function handleReferralsValidate($request, $method) {
    if ($method !== 'POST') {
        return ResellerAPI::error('Method not allowed', 'METHOD_NOT_ALLOWED', 405);
    }

    $code = trim($request['referral_code'] ?? '');
    if ($code === '') {
        return ResellerAPI::error('Referral code is required', 'VALIDATION_ERROR', 400);
    }

    $referral = new Referral();
    if (!$referral->isEnabled()) {
        return ResellerAPI::error('Referral program is currently disabled', 'REFERRAL_DISABLED', 400);
    }

    $validation = $referral->validateCode($code);
    if ($validation['valid']) {
        return ResellerAPI::success('Valid referral code', [
            'valid' => true,
            'referrer_name' => $validation['name'],
        ]);
    }

    return ResellerAPI::error('Invalid referral code', 'INVALID_CODE', 400);
}
