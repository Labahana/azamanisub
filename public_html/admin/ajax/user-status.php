<?php

declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/config/autoload.php';

use App\Admin;

Security::initSession();
Auth::requireAdmin();
Security::requireCsrf();

$userId = Security::sanitizeInt($_POST['user_id'] ?? 0);
$action = strtolower(Security::sanitizeString($_POST['status_action'] ?? ''));

if ($userId <= 0 || !in_array($action, ['suspend', 'activate'], true)) {
    json_response(false, 'Invalid request.', 422);
}

$adminService = new Admin();
$user = $adminService->getUser($userId);
if (!$user) {
    json_response(false, 'User not found.', 404);
}

$adminId = (int) Auth::adminId();

try {
    if ($action === 'suspend') {
        if ($user['status'] === 'suspended') {
            json_response(false, 'User is already suspended.', 422);
        }
        $adminService->suspendUser($adminId, $userId);
        json_response(true, 'User suspended successfully.', 200);
    }

    if ($user['status'] === 'active') {
        json_response(false, 'User is already active.', 422);
    }
    $adminService->activateUser($adminId, $userId);
    json_response(true, 'User activated successfully.', 200);
} catch (Throwable $e) {
    app_log('admin user-status', 'error', $e);
    json_response(false, 'Action failed.', 500);
}
