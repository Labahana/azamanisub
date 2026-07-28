<?php
/**
 * Token Refresh Endpoint
 * POST /api/v1/app-refresh
 *
 * Exchanges a valid refresh_token for a new access_token.
 */

if (!defined('APP_RUNNING')) {
    exit('Direct access forbidden');
}

function handleAppRefresh($request) {
    try {
        $refreshToken = $request['refresh_token'] ?? null;

        if (!$refreshToken) {
            return ResellerAPI::error('Missing refresh_token', 'MISSING_TOKEN', 400);
        }

        $payload = JWT::verify($refreshToken);

        if (!$payload) {
            return ResellerAPI::error('Invalid or expired refresh token. Please log in again.', 'INVALID_TOKEN', 401);
        }

        if (($payload['type'] ?? '') !== 'refresh') {
            return ResellerAPI::error('Invalid token type. Use a refresh token.', 'WRONG_TOKEN_TYPE', 400);
        }

        $userId = (int) ($payload['sub'] ?? 0);
        if ($userId <= 0) {
            return ResellerAPI::error('Invalid token payload', 'INVALID_TOKEN', 401);
        }

        $pdo = Database::getInstance()->getConnection();
        $user = fetch_user_app_auth_row($pdo, $userId);

        if (!$user || (string) ($user['status'] ?? 'active') !== 'active') {
            return ResellerAPI::error('Account not found or suspended', 'ACCOUNT_INVALID', 403);
        }

        $newAccessToken = JWT::createAccessToken($user);

        return ResellerAPI::success('Token refreshed', [
            'access_token' => $newAccessToken,
            'token_type'   => 'Bearer',
            'expires_in'   => 86400,
            'user'         => format_app_auth_user_payload($user),
        ]);
    } catch (Throwable $e) {
        error_log('app-refresh failed: ' . $e->getMessage() . ' in ' . $e->getFile() . ':' . $e->getLine());
        return ResellerAPI::error(
            'Session refresh failed. Please log in again.',
            'REFRESH_FAILED',
            500
        );
    }
}
