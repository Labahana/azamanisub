<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/config/autoload.php';

use App\Exceptions\AuthException;
use App\ResellerAPI;

Security::initSession();
Auth::requireUser();
Security::requireCsrf();

$label = Security::sanitizeString($_POST['label'] ?? '');
if ($label === '') {
    json_response(false, 'Label is required.', 422);
}

try {
    $userId = (int) Auth::userId();
    $key = (new ResellerAPI())->generateKey($userId, $label);

    json_response(true, 'API key created. Copy your secret now — it will not be shown again.', 200, [
        'public_key' => $key['public_key'],
        'secret_key' => $key['secret_key'],
    ]);
} catch (AuthException $e) {
    json_response(false, $e->getMessage(), $e->httpCode());
}
