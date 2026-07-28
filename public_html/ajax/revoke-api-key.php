<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/config/autoload.php';

use App\ResellerAPI;

Security::initSession();
Auth::requireUser();
Security::requireCsrf();

$keyId = (int) ($_POST['key_id'] ?? 0);
$userId = (int) Auth::userId();

if ($keyId <= 0) {
    json_response(false, 'Invalid key.', 422);
}

$ok = (new ResellerAPI())->revoke($userId, $keyId);
json_response($ok, $ok ? 'API key revoked.' : 'Key not found.', $ok ? 200 : 404);
