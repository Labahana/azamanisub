<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/config/autoload.php';

use App\ExamPins;
use App\Exceptions\ApiException;
use App\Exceptions\WalletException;

Security::initSession();
Auth::requireUser();
Security::requireCsrf();
Security::rateLimit('purchase', Auth::userId());

$userId = (int) Auth::userId();
require_pin($userId, $_POST['pin'] ?? '');

$planId = Security::sanitizeInt($_POST['plan_id'] ?? 0);
$validation = Security::validate($_POST, [
    'phone'    => 'required|phone',
    'quantity' => 'required|numeric',
]);
if (!$validation['valid']) {
    json_response(false, implode(' ', $validation['errors']), 422);
}

if ($planId <= 0) {
    json_response(false, 'Please select an exam plan.', 422);
}

$data = $validation['data'];
$qty  = max(1, (int) $data['quantity']);

try {
    $service = ExamPins::forPlan($planId);
    $plan    = $service->getPlan($planId);
    if (!$plan) {
        json_response(false, 'Invalid exam PIN plan.', 422);
    }
    $amount = (float) $plan['price'] * $qty;
    if ($amount <= 0) {
        json_response(false, 'Invalid exam PIN plan.', 422);
    }

    $result = $service->purchase($userId, $amount, [
        'plan_id'  => $planId,
        'phone'    => Security::sanitizePhone($data['phone']),
        'quantity' => $qty,
    ]);
    json_purchase_response($result, 'Exam PIN');
} catch (WalletException $e) {
    json_exception_response($e, 'Insufficient balance.', 'process-exam');
} catch (ApiException $e) {
    json_exception_response($e, 'Purchase failed. Please try again.', 'process-exam');
} catch (Throwable $e) {
    json_exception_response($e, 'Purchase failed. Please try again.', 'process-exam');
}
