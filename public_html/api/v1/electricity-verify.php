<?php
/**
 * Electricity Verify Endpoint
 * POST /api/v1/electricity/verify
 */

function handleElectricityVerify($api, $request, $method) {
    if ($method !== 'POST') {
        return ResellerAPI::error('Method not allowed', 'METHOD_NOT_ALLOWED', 405);
    }

    $disco = $request['disco'] ?? $request['disco_id'] ?? null;
    $meterNumber = $request['meter_number'] ?? null;
    $meterType = $request['meter_type'] ?? 'prepaid';

    if (!$disco || !$meterNumber) {
        return ResellerAPI::error('Missing required fields: disco, meter_number', 'VALIDATION_ERROR');
    }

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
        return ResellerAPI::error('Invalid or unavailable DISCO', 'INVALID_DISCO');
    }

    $electricity = new Electricity();
    $result = $electricity->verifyMeter((int)$discoRecord['id'], $meterNumber, $meterType);

    if ($result['success']) {
        return ResellerAPI::success($result['message'] ?? 'Meter validated successfully', [
            'customer_name' => $result['customer_name'],
            'customer_address' => $result['customer_address'] ?? '',
            'tariff_class' => $result['tariff_class'] ?? null,
        ]);
    }

    return ResellerAPI::error($result['message'] ?? 'Verification failed', 'VERIFY_FAILED');
}
