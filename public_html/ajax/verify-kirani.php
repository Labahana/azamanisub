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
$number = ProviderPurchaseHelper::normalizeLocalNumber($accountNumber);

if (!preg_match('/^0\d{10}$/', $number)) {
    echo json_encode(['success' => false, 'message' => 'Enter a valid Kirani number in 08012345678 format.']);
    exit;
}

echo json_encode([
    'success' => true,
    'message' => 'Number format is valid.',
    'number' => $number,
    'csrf_token' => Security::generateCsrfToken(),
]);
exit;
