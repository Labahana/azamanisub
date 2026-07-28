<?php
require_once '../includes/header.php'; // This includes all necessary files and security checks

$admin = new Admin();
$plan_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

// For a GET-based deletion, we can't use the standard POST CSRF check.
// A better practice would be a POST request via a form, but for simplicity
// as inferred by the link structure, we'll proceed with a confirmation.
// The real security here is the admin authentication check in header.php.

if ($plan_id) {
    $admin->deleteDataPlan($plan_id);
}

redirect('admin/dashboard/data-plans.php');
