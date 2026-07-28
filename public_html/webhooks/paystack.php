<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/config/autoload.php';

use App\PaymentGateway;
use App\Referral;

$payload = (string) file_get_contents('php://input');
$signature = $_SERVER['HTTP_X_PAYSTACK_SIGNATURE'] ?? '';

if (!Security::webhookSignatureValid($payload, $signature, PAYSTACK_WEBHOOK_SECRET)) {
    http_response_code(401);
    exit('Invalid signature');
}

$event = json_decode($payload, true);
if (($event['event'] ?? '') !== 'charge.success') {
    http_response_code(200);
    exit('Ignored');
}

$data = $event['data'] ?? [];
$reference = $data['reference'] ?? '';
$amount = ((int) ($data['amount'] ?? 0)) / 100;
$userId = (int) ($data['metadata']['user_id'] ?? 0);

if ($reference && $userId && $amount > 0) {
    $pg = new PaymentGateway();
    if ($pg->processWebhookFunding('paystack', $reference, $amount, $userId)) {
        (new Referral())->rewardOnFunding($userId, $amount);
    }
}

http_response_code(200);
echo 'OK';
