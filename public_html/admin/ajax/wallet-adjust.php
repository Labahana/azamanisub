<?php

declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/config/autoload.php';

use App\Admin;
use App\Exceptions\WalletException;

Security::initSession();
Auth::requireAdmin();
Security::requireCsrf();

$userId = Security::sanitizeInt($_POST['user_id'] ?? 0);
$action = strtolower(Security::sanitizeString($_POST['wallet_action'] ?? ''));
$amount = Security::sanitizeFloat($_POST['amount'] ?? 0);
$note   = Security::sanitizeString($_POST['note'] ?? '');

if ($userId <= 0 || !in_array($action, ['credit', 'debit'], true)) {
    json_response(false, 'Invalid request.', 422);
}

if ($amount <= 0) {
    json_response(false, 'Amount must be greater than zero.', 422);
}

$adminService = new Admin();
$user = $adminService->getUser($userId);
if (!$user) {
    json_response(false, 'User not found.', 404);
}

$adminId = (int) Auth::adminId();
$note    = $note !== '' ? $note : ($action === 'credit' ? 'Admin credit' : 'Admin debit');

try {
    if ($action === 'credit') {
        $adminService->creditUser($adminId, $userId, $amount, $note);
        json_response(true, format_money($amount) . ' credited to wallet successfully.', 200);
    }

    $adminService->debitUser($adminId, $userId, $amount, $note);
    json_response(true, format_money($amount) . ' debited from wallet successfully.', 200);
} catch (WalletException $e) {
    json_exception_response($e, 'Wallet adjustment failed.', 'admin wallet-adjust');
} catch (Throwable $e) {
    json_exception_response($e, 'Wallet adjustment failed.', 'admin wallet-adjust');
}
