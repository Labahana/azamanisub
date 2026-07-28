<?php
header('Content-Type: application/json');
require_once '../config/config.php';
require_once '../config/constants.php';
require_once '../config/autoload.php';
require_once '../includes/helpers.php';

if (!Auth::isLoggedIn()) {
    echo json_encode(['success' => false, 'message' => 'Authentication required.']);
    exit;
}

if (!Security::validateCsrfToken()) {
    echo json_encode(['success' => false, 'message' => 'Invalid security token.']);
    exit;
}

$accountNumber = trim((string) ($_POST['account_number'] ?? ''));
$accountType = ProviderPurchaseHelper::normalizeAccountType($_POST['account_type'] ?? 'phone_number');
$local = ProviderPurchaseHelper::normalizeLocalNumber($accountNumber);

if (!preg_match('/^0\d{10}$/', $local)) {
    echo json_encode(['success' => false, 'message' => 'Enter a valid number in 08012345678 format.']);
    exit;
}

echo json_encode([
    'success' => true,
    'message' => 'Number format is valid.',
    'account_type' => $accountType,
    'number' => $local,
    'csrf_token' => Security::generateCsrfToken(),
]);
exit;
