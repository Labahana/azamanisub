<?php

declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/config/autoload.php';

Security::initSession();
Auth::requireAdmin();
Security::requireCsrf();

$id = Security::sanitizeInt($_POST['id'] ?? 0);

if ($id <= 0) {
    json_response(false, 'Invalid provider.', 422);
}

$pdo = Database::getInstance();

$stmt = $pdo->prepare('SELECT * FROM api_providers WHERE id = ? LIMIT 1');
$stmt->execute([$id]);
$provider = $stmt->fetch();

if (!$provider) {
    json_response(false, 'Provider not found.', 404);
}

$linked = 0;
foreach (['data_plans', 'cable_plans', 'electricity_plans', 'exam_plans'] as $table) {
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM {$table} WHERE api_provider_id = ?");
    $stmt->execute([$id]);
    $linked += (int) $stmt->fetchColumn();
}

if ($linked > 0) {
    json_response(false, 'Cannot delete: this provider is linked to ' . $linked . ' plan(s). Remove links first.', 422);
}

$pdo->prepare('DELETE FROM api_providers WHERE id = ?')->execute([$id]);

foreach (api_provider_services_list($provider) as $svc) {
    cache_forget("provider:{$svc}");
}

json_response(true, '"' . ($provider['name'] ?? 'Provider') . '" deleted successfully.', 200);
