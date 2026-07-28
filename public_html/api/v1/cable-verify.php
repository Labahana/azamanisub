<?php
/**
 * Cable Verify Endpoint
 * POST /api/v1/cable/verify
 */

function handleCableVerify($api, $request, $method) {
    if ($method !== 'POST') {
        return ResellerAPI::error('Method not allowed', 'METHOD_NOT_ALLOWED', 405);
    }

    $smartcard = $request['smartcard_number'] ?? $request['smartcard'] ?? null;
    $provider = $request['provider'] ?? null;

    if (!$smartcard || !$provider) {
        return ResellerAPI::error('Missing required fields: provider, smartcard_number', 'VALIDATION_ERROR');
    }

    $pdo = Database::getInstance()->getConnection();
    $providerKey = strtolower(trim((string)$provider));
    $stmt = $pdo->prepare(
        "SELECT id FROM cable_providers
         WHERE LOWER(name) LIKE ? OR LOWER(name) = ?
         LIMIT 1"
    );
    $stmt->execute(['%' . $providerKey . '%', $providerKey]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$row) {
        return ResellerAPI::error('Invalid cable provider', 'INVALID_PROVIDER');
    }

    $cable = new CableTV();
    $result = $cable->verifySmartcard((int)$row['id'], $smartcard);

    if ($result['success']) {
        return ResellerAPI::success($result['message'] ?? 'Smartcard verified successfully', [
            'customer_name' => $result['customer_name'],
            'customer_number' => $result['customer_number'] ?? $smartcard,
        ]);
    }

    return ResellerAPI::error($result['message'] ?? 'Verification failed', 'VERIFY_FAILED');
}
