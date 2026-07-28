<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/config/autoload.php';

Security::initSession();
Auth::requireUser();
Security::requireCsrf();

$current = $_POST['current_password'] ?? '';
$new     = $_POST['new_password'] ?? '';
$confirm = $_POST['new_password_confirm'] ?? '';

if (strlen($new) < 8) {
    json_response(false, 'New password must be at least 8 characters.', 422);
}

if ($new !== $confirm) {
    json_response(false, 'New passwords do not match.', 422);
}

$userId = (int) Auth::userId();
$pdo    = Database::getInstance();
$stmt   = $pdo->prepare('SELECT password FROM users WHERE id = ? LIMIT 1');
$stmt->execute([$userId]);
$row = $stmt->fetch();

if (!$row || !Security::verifyPassword($current, $row['password'])) {
    json_response(false, 'Current password is incorrect.', 422);
}

if (Security::verifyPassword($new, $row['password'])) {
    json_response(false, 'New password must be different from current password.', 422);
}

$hash = Security::hashPassword($new);
$pdo->prepare('UPDATE users SET password = ?, updated_at = NOW() WHERE id = ?')
    ->execute([$hash, $userId]);

Auth::logActivity($userId, null, 'password_changed', 'User changed password');
json_response(true, 'Password updated successfully.', 200);
