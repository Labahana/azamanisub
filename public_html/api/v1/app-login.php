<?php
/**
 * Mobile App Login Endpoint
 * POST /api/v1/app-login
 *
 * Exchanges user credentials (phone + password) for JWT tokens.
 * Returns access_token (24h) and refresh_token (30d).
 * Separate from the reseller API key system.
 */

if (!defined('APP_RUNNING')) {
    exit('Direct access forbidden');
}

function handleAppLogin($request) {
    try {
        $phone = trim((string) ($request['phone'] ?? ''));
        $password = (string) ($request['password'] ?? '');

        if ($phone === '' || $password === '') {
            return ResellerAPI::error('Phone and password are required', 'MISSING_CREDENTIALS', 400);
        }

        $pdo = Database::getInstance()->getConnection();
        $user = fetch_user_app_auth_by_phone($pdo, $phone);

        if (!$user) {
            return ResellerAPI::error('Invalid phone number or password', 'INVALID_CREDENTIALS', 401);
        }

        $lockedUntil = $user['login_locked_until'] ?? null;
        if (!empty($lockedUntil) && strtotime((string) $lockedUntil) > time()) {
            $remaining = (int) ceil((strtotime((string) $lockedUntil) - time()) / 60);
            return ResellerAPI::error(
                "Account is temporarily locked. Try again in {$remaining} minutes.",
                'ACCOUNT_LOCKED',
                403
            );
        }

        if (empty($user['password']) || !password_verify($password, (string) $user['password'])) {
            record_app_login_failure($pdo, (int) $user['id']);
            return ResellerAPI::error('Invalid phone number or password', 'INVALID_CREDENTIALS', 401);
        }

        $status = (string) ($user['status'] ?? 'active');
        if ($status !== 'active') {
            return ResellerAPI::error('Account is not active', 'ACCOUNT_SUSPENDED', 403);
        }

        clear_app_login_attempts($pdo, (int) $user['id']);

        $accessToken = JWT::createAccessToken($user);
        $refreshToken = JWT::createRefreshToken($user);

        return ResellerAPI::success('Login successful', [
            'access_token'  => $accessToken,
            'refresh_token' => $refreshToken,
            'token_type'    => 'Bearer',
            'expires_in'    => 86400,
            'user'          => format_app_auth_user_payload($user),
        ]);
    } catch (Throwable $e) {
        error_log('app-login failed: ' . $e->getMessage() . ' in ' . $e->getFile() . ':' . $e->getLine());
        return ResellerAPI::error(
            'Login failed due to a server error. Please try again or contact support.',
            'LOGIN_FAILED',
            500
        );
    }
}
