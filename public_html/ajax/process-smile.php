<?php
header('Content-Type: application/json');

require_once '../config/config.php';
require_once '../config/constants.php';
require_once '../config/autoload.php';
require_once '../includes/helpers.php';

if (!Auth::isLoggedIn()) {
    echo json_encode(['success' => false, 'message' => 'Authentication required. Please log in.']);
    exit;
}

if (!Security::validateCsrfToken()) {
    echo json_encode(['success' => false, 'message' => 'Invalid security token. Please refresh the page and try again.']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request method.']);
    exit;
}

$userId = $_SESSION['user_id'];
$purchaseType = strtolower(trim((string) ($_POST['purchase_type'] ?? 'bundle')));
$accountNumber = trim((string) ($_POST['account_number'] ?? ''));
$accountType = trim((string) ($_POST['account_type'] ?? 'phone_number'));
$pin = $_POST['transaction_pin'] ?? '';

if ($accountNumber === '' || $pin === '') {
    echo json_encode(['success' => false, 'message' => 'Please fill in all required fields.']);
    exit;
}

if (!in_array($purchaseType, ['bundle', 'airtime'], true)) {
    echo json_encode(['success' => false, 'message' => 'Invalid purchase type.']);
    exit;
}

$smile = new Smile();

if ($purchaseType === 'airtime') {
    $airtimeAmount = filter_input(INPUT_POST, 'airtime_amount', FILTER_VALIDATE_FLOAT);
    if ($airtimeAmount === false || $airtimeAmount === null) {
        echo json_encode(['success' => false, 'message' => 'Please enter a valid airtime amount.']);
        exit;
    }
} else {
    $planId = filter_input(INPUT_POST, 'plan_id', FILTER_VALIDATE_INT);
    if (!$planId) {
        echo json_encode(['success' => false, 'message' => 'Please select a data plan.']);
        exit;
    }
}

$auth = new Auth();
$currentUser = $auth->user();

if ($currentUser['pin_locked_until'] && strtotime($currentUser['pin_locked_until']) > time()) {
    $remaining = strtotime($currentUser['pin_locked_until']) - time();
    echo json_encode(['success' => false, 'message' => 'Your account is locked. Please try again in ' . ceil($remaining / 60) . ' minutes.']);
    exit;
}

if (!password_verify($pin, $currentUser['transaction_pin'])) {
    echo json_encode($auth->handleFailedPinAttempt($userId));
    exit;
}

if ($purchaseType === 'airtime') {
    $result = $smile->purchaseAirtime($userId, (float) $airtimeAmount, $accountNumber, false, $accountType);
    $serviceLabel = 'Smile Airtime';
    $description = 'Smile airtime top-up for account ' . $accountNumber;
} else {
    $result = $smile->purchase($userId, $planId, $accountNumber, false, $accountType);
    $serviceLabel = 'Smile Internet';
    $description = 'Smile data subscription for account ' . $accountNumber;
}

if ($result['success']) {
    $auth->clearPinAttempts($userId);

    if (!empty($currentUser['email'])) {
        try {
            $mailer = new Mailer();
            if ($mailer->isEnabled()) {
                $mailer->sendTransactionReceipt($currentUser['email'], $currentUser, [
                    'service' => $serviceLabel,
                    'description' => $description,
                    'amount' => $result['amount'] ?? 0,
                    'reference' => $result['reference'] ?? 'N/A',
                    'balance_after' => $result['balance'] ?? 0,
                ]);
            }
        } catch (Exception $e) {
            error_log('Transaction receipt email failed: ' . $e->getMessage());
        }
    }
} elseif (!empty($currentUser['email']) && isset($result['reference'])) {
    try {
        $mailer = new Mailer();
        if ($mailer->isEnabled()) {
            $mailer->sendTransactionFailed($currentUser['email'], $currentUser, [
                'service' => $serviceLabel,
                'amount' => $result['amount'] ?? 0,
                'reference' => $result['reference'] ?? 'N/A',
            ], $result['message'] ?? 'Transaction failed');
        }
    } catch (Exception $e) {
        error_log('Transaction failed email failed: ' . $e->getMessage());
    }
}

$result['csrf_token'] = Security::generateCsrfToken();
echo json_encode($result);
exit;
