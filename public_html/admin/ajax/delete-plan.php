<?php

declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/config/autoload.php';

Security::initSession();
Auth::requireAdmin();
Security::requireCsrf();

$type = strtolower(Security::sanitizeString($_POST['type'] ?? ''));
$id   = Security::sanitizeInt($_POST['id'] ?? 0);

$tables = [
    'data'        => ['table' => 'data_plans', 'cache' => true],
    'cable'       => ['table' => 'cable_plans', 'cache' => false],
    'electricity' => ['table' => 'electricity_plans', 'cache' => false],
    'exam'        => ['table' => 'exam_plans', 'cache' => false],
];

if ($id <= 0 || !isset($tables[$type])) {
    json_response(false, 'Invalid plan.', 422);
}

$pdo   = Database::getInstance();
$table = $tables[$type]['table'];

$stmt = $pdo->prepare("SELECT * FROM {$table} WHERE id = ? LIMIT 1");
$stmt->execute([$id]);
$plan = $stmt->fetch();

if (!$plan) {
    json_response(false, 'Plan not found.', 404);
}

$pdo->prepare("DELETE FROM {$table} WHERE id = ?")->execute([$id]);

if ($tables[$type]['cache'] && !empty($plan['network'])) {
    cache_forget('data_plans:' . $plan['network']);
}

$name = (string) ($plan['name'] ?? 'Plan');
json_response(true, "\"{$name}\" deleted successfully.", 200);
