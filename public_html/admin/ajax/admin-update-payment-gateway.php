<?php

declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/config/autoload.php';

Security::initSession();
Auth::requireAdmin();
Security::requireCsrf();

$name         = Security::sanitizeString($_POST['name'] ?? '');
$apiKey       = Security::sanitizeString($_POST['api_key'] ?? '');
$secretKey    = Security::sanitizeString($_POST['secret_key'] ?? '');
$contractCode = Security::sanitizeString($_POST['contract_code'] ?? '');
$baseUrl      = trim(Security::sanitizeString($_POST['base_url'] ?? ''));
$status       = Security::sanitizeString($_POST['status'] ?? 'inactive');

if ($name === '') {
    json_response(false, 'Gateway name is required.', 422);
}

if (!in_array($status, ['active', 'inactive'], true)) {
    json_response(false, 'Invalid status.', 422);
}

if ($baseUrl !== '' && !filter_var($baseUrl, FILTER_VALIDATE_URL)) {
    json_response(false, 'Invalid base URL.', 422);
}

try {
    $pdo = Database::getInstance();

    if ($status === 'active') {
        $pdo->prepare(
            "UPDATE payment_gateways SET status = 'inactive' WHERE name != ?"
        )->execute([$name]);
    }

    $stmt = $pdo->prepare(
        'UPDATE payment_gateways
         SET api_key = ?, secret_key = ?, contract_code = ?, base_url = ?, status = ?, updated_at = NOW()
         WHERE name = ?'
    );
    $stmt->execute([$apiKey, $secretKey, $contractCode, $baseUrl ?: null, $status, $name]);

    if ($stmt->rowCount() === 0) {
        json_response(false, 'Gateway not found.', 404);
    }

    json_response(true, ucfirst($name) . ' settings saved successfully.');
} catch (Throwable $e) {
    json_exception_response($e, 'Could not save gateway settings.', 'admin-update-payment-gateway');
}
