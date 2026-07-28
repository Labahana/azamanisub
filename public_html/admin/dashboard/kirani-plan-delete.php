<?php
// Minimal bootstrap for delete operation (no header/sidebar)
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/constants.php';
require_once __DIR__ . '/../../config/autoload.php';
require_once __DIR__ . '/../../includes/helpers.php';

// Admin check
if (!Auth::isAdmin()) {
    redirect('admin/index.php');
}

$admin = new Admin();

if (isset($_GET['id'])) {
    $success = $admin->deleteKiraniPlan(intval($_GET['id']));
    if ($success) {
        redirect('admin/dashboard/kirani-plans.php?deleted=1');
    } else {
        redirect('admin/dashboard/kirani-plans.php?error=Failed to delete plan');
    }
} else {
    redirect('admin/dashboard/kirani-plans.php');
}
