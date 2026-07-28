<?php
header('Content-Type: application/json');

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once '../config/config.php';
require_once '../config/constants.php';
require_once '../config/autoload.php';
require_once '../includes/helpers.php';

try {
    if (!Auth::isLoggedIn()) {
        echo json_encode(['success' => false, 'message' => 'Authentication required.']);
        exit;
    }

    if (!Security::validateCsrfToken()) {
        echo json_encode(['success' => false, 'message' => 'Invalid security token. Please refresh and try again.']);
        exit;
    }

    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        echo json_encode(['success' => false, 'message' => 'Invalid request method.']);
        exit;
    }

    if (empty($_POST['consent'])) {
        echo json_encode(['success' => false, 'message' => 'You must confirm that the ID provided belongs to you.']);
        exit;
    }

    $idType = strtolower(trim((string) ($_POST['id_type'] ?? '')));
    $idNumber = sanitize_id_number($_POST['id_number'] ?? '');

    if (!in_array($idType, ['bvn', 'nin'], true)) {
        echo json_encode(['success' => false, 'message' => 'Select either BVN or NIN.']);
        exit;
    }

    if (!preg_match('/^\d{11}$/', $idNumber)) {
        echo json_encode(['success' => false, 'message' => strtoupper($idType) . ' must be exactly 11 digits.']);
        exit;
    }

    $userId = (int) $_SESSION['user_id'];
    $gateway = new PaymentGateway();

    $save = $gateway->saveUserKyc($userId, $idType, $idNumber);
    if (!$save['success']) {
        echo json_encode(['success' => false, 'message' => $save['message'] ?? 'Could not save identity details.']);
        exit;
    }

    $virtualAccount = (new Wallet())->getVirtualAccount($userId);
    if (empty($virtualAccount['success']) || empty($virtualAccount['account_number'])) {
        $code = (string) ($virtualAccount['code'] ?? '');
        if ($code === 'no_gateway' || !empty($virtualAccount['gateway_inactive'])) {
            echo json_encode([
                'success' => true,
                'message' => 'Identity saved. Your funding account will be ready once the payment gateway is activated.',
                'csrf_token' => Security::generateCsrfToken(),
            ]);
            exit;
        }

        echo json_encode([
            'success' => false,
            'message' => $virtualAccount['message'] ?? 'Identity saved but funding account could not be created.',
            'code' => $code !== '' ? $code : null,
            'csrf_token' => Security::generateCsrfToken(),
        ]);
        exit;
    }

    echo json_encode([
        'success' => true,
        'message' => 'Identity verified. Your funding account is ready.',
        'accounts' => $virtualAccount['all_accounts'] ?? [[
            'bank_name' => $virtualAccount['bank_name'] ?? '',
            'account_number' => $virtualAccount['account_number'],
            'account_name' => $virtualAccount['account_name'] ?? '',
        ]],
        'csrf_token' => Security::generateCsrfToken(),
    ]);
} catch (Throwable $e) {
    error_log('update-kyc failed: ' . $e->getMessage() . ' in ' . $e->getFile() . ':' . $e->getLine());
    echo json_encode([
        'success' => false,
        'message' => 'Server error during verification. Please try again or contact support.',
    ]);
}
exit;
