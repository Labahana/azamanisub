<?php
require_once '../includes/header.php';

if (!isset($_GET['id'])) {
    redirect('admin/dashboard/exam-providers.php');
}

$admin = new Admin();
$id = (int)$_GET['id'];

$admin->deleteExamProvider($id);
$admin->logActivity("Deleted exam provider ID: $id");

redirect('admin/dashboard/exam-providers.php');
?>
