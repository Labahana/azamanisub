<?php
require_once '../includes/header.php';

$admin = new Admin();
$plan_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($plan_id) {
    $admin->deleteCablePlan($plan_id);
}

redirect('admin/dashboard/cable-plans.php');
