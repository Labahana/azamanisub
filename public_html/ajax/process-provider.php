<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/config/autoload.php';

use App\Airtime;
use App\Data;
use App\Exceptions\ApiException;
use App\Exceptions\WalletException;

Security::initSession();
Auth::requireUser();
Security::requireCsrf();
Security::rateLimit('purchase', Auth::userId());

$userId = (int) Auth::userId();
require_pin($userId, $_POST['pin'] ?? '');

$provider = Security::sanitizeString($_POST['provider'] ?? '');
$service = Security::sanitizeString($_POST['service'] ?? '');

if (!in_array($provider, ['alpha', 'kirani', 'smile'], true)) {
    json_response(false, 'Invalid provider.', 422);
}

$validation = Security::validate($_POST, [
    'network' => 'required',
    'phone'   => 'required|phone',
]);
if (!$validation['valid']) {
    json_response(false, implode(' ', $validation['errors']), 422);
}

$data = $validation['data'];
$phone = Security::sanitizePhone($data['phone']);
$network = strtoupper($data['network']);

try {
    if ($service === 'data') {
        $planId = (int) ($_POST['plan_id'] ?? 0);
        if ($planId <= 0) {
            json_response(false, 'Select a data plan.', 422);
        }
        $svc = new Data($provider);
        $price = $svc->resolvePrice($userId, $planId);
        $result = $svc->purchase($userId, $price, [
            'network' => strtolower($network),
            'phone'   => $phone,
            'plan_id' => $planId,
        ]);
    } else {
        $amount = Security::sanitizeFloat($_POST['amount'] ?? 0);
        if ($amount < 50) {
            json_response(false, 'Minimum airtime is ₦50.', 422);
        }
        $svc = new Airtime($provider);
        $charge = $svc->getPrice($userId, $network, $amount);
        $result = $svc->purchase($userId, $charge, [
            'network' => $network,
            'phone'   => $phone,
            'amount'  => $amount,
        ]);
    }
    json_purchase_response($result, 'Purchase');
} catch (WalletException $e) {
    json_exception_response($e, 'Insufficient balance.', 'process-provider');
} catch (ApiException $e) {
    json_exception_response($e, 'Purchase failed. Please try again.', 'process-provider');
} catch (Throwable $e) {
    json_exception_response($e, 'Purchase failed. Please try again.', 'process-provider');
}
