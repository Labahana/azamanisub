<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/config/autoload.php';

Security::initSession();
Auth::requireUser();

$phone = Security::sanitizePhone($_GET['phone'] ?? $_POST['phone'] ?? '');
if ($phone === '' || !preg_match('/^0[789][01]\d{8}$/', $phone)) {
    json_response(false, 'Invalid Nigerian phone number.', 422);
}

json_response(true, 'Phone number is valid.', 200, ['phone' => $phone]);
