<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/config/autoload.php';

Security::initSession();
Auth::requireUser();
Security::requireCsrf();

$pin     = (string) ($_POST['pin'] ?? '');
$confirm = (string) ($_POST['pin_confirm'] ?? '');

if (!preg_match('/^\d{4}$/', $pin) || $pin !== $confirm) {
    json_response(false, 'PIN must match and be exactly 4 digits.', 422);
}

$userId = (int) Auth::userId();
$pdo    = Database::getInstance();
$stmt   = $pdo->prepare(
    'SELECT transaction_pin FROM users WHERE id = ? LIMIT 1'
);
$stmt->execute([$userId]);
$row = $stmt->fetch();

$hasExistingPin = !empty($row['transaction_pin']);

if ($hasExistingPin) {
    $currentPin = (string) ($_POST['current_pin'] ?? '');
    if (!preg_match('/^\d{4}$/', $currentPin)) {
        json_response(false, 'Enter your current 4-digit PIN.', 422);
    }

    require_pin($userId, $currentPin);

    if (password_verify($pin, (string) $row['transaction_pin'])) {
        json_response(false, 'New PIN must be different from your current PIN.', 422);
    }
}

$hash = password_hash($pin, PASSWORD_BCRYPT);
$upd  = $pdo->prepare(
    'UPDATE users SET transaction_pin = ?, transaction_pin_set = 1, pin_attempts = 0, pin_locked_until = NULL WHERE id = ?'
);
$upd->execute([$hash, $userId]);

$message = $hasExistingPin ? 'Transaction PIN changed successfully.' : 'Transaction PIN set successfully.';

json_response(true, $message, 200);
