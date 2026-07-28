<?php
header('Content-Type: application/json');
require_once '../config/config.php';
require_once '../config/autoload.php';
require_once '../includes/helpers.php';

session_start();

if (!Auth::isAdmin()) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized.']);
    exit;
}

if (!Security::validateCsrfToken()) {
    echo json_encode(['success' => false, 'message' => 'Invalid security token.']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $clean = function($key) {
        return htmlspecialchars(trim($_POST[$key] ?? ''), ENT_QUOTES, 'UTF-8');
    };
    $settings = [
        'site_name' => $clean('site_name'),
        'contact_email' => filter_input(INPUT_POST, 'contact_email', FILTER_VALIDATE_EMAIL) ?: '',
        'signup_bonus' => filter_input(INPUT_POST, 'signup_bonus', FILTER_VALIDATE_FLOAT) ?: 0,
        'referral_bonus' => filter_input(INPUT_POST, 'referral_bonus', FILTER_VALIDATE_FLOAT) ?: 0,
        'maintenance_mode' => filter_input(INPUT_POST, 'maintenance_mode', FILTER_VALIDATE_INT) ?? 0,
        'minimum_funding' => filter_input(INPUT_POST, 'minimum_funding', FILTER_VALIDATE_FLOAT) ?: 0,
        'whatsapp_number' => $clean('whatsapp_number'),
        'announcement_text' => $clean('announcement_text'),
        'user_registration' => filter_input(INPUT_POST, 'user_registration', FILTER_VALIDATE_INT) ?? 1,
        // Welcome notification settings
        'welcome_notification_enabled' => filter_input(INPUT_POST, 'welcome_notification_enabled', FILTER_VALIDATE_INT) ?? 0,
        'welcome_title' => $clean('welcome_title'),
        'welcome_message' => $clean('welcome_message'),
    ];
    
    $admin = new Admin();
    if ($admin->updateSettings($settings)) {
        $response = ['success' => true, 'message' => 'Settings updated successfully.'];
    } else {
        $response = ['success' => false, 'message' => 'Failed to update settings.'];
    }
} else {
    $response = ['success' => false, 'message' => 'Invalid request method.'];
}

$response['csrf_token'] = Security::generateCsrfToken();
echo json_encode($response);
exit;
