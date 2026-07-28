<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/config/autoload.php';

Security::initSession();
Auth::requireUser();
Security::requireCsrf();

$validation = Security::validate($_POST, [
    'first_name' => 'required',
    'last_name'  => 'required',
    'phone'      => 'phone',
]);
if (!$validation['valid']) {
    json_response(false, implode(' ', $validation['errors']), 422);
}

$data = $validation['data'];
$userId = (int) Auth::userId();

$pdo = Database::getInstance();
$stmt = $pdo->prepare(
    'UPDATE users SET first_name = ?, last_name = ?, phone = ?, updated_at = NOW() WHERE id = ?'
);
$stmt->execute([
    Security::sanitizeString($data['first_name']),
    Security::sanitizeString($data['last_name']),
    $data['phone'] ? Security::sanitizePhone($data['phone']) : null,
    $userId,
]);

Auth::logActivity($userId, null, 'profile_updated', 'User updated profile');
json_response(true, 'Profile updated.', 200);
