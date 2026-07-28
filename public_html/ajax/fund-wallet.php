<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/config/autoload.php';

Security::initSession();
Auth::requireUser();
Security::requireCsrf();

json_response(
    false,
    'Please fund your wallet by transferring to your dedicated bank account on the Wallet page.',
    422
);
