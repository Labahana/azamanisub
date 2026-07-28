<?php

// Load dependencies
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/constants.php';
require_once __DIR__ . '/../../config/autoload.php';
require_once __DIR__ . '/../../includes/helpers.php';

// Admin area protection
if (!Auth::isAdmin()) {
    redirect('admin/index.php');
}

$adminUser = (new Auth())->admin();

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - <?php echo e(SITE_NAME); ?></title>
    <link rel="icon" type="image/jpeg" href="<?php echo e(url('assets/images/logo.jpg')); ?>">
    <link rel="stylesheet" href="<?php echo e(url('assets/css/admin.css')); ?>">
    <link rel="stylesheet" href="<?php echo e(url('assets/css/toast.css')); ?>">
    <link rel="stylesheet" href="<?php echo e(url('assets/css/admin-modal.css')); ?>">
</head>
<body>
    <div class="dashboard-container">
        <?php include 'sidebar.php'; ?>
        <div class="main-content">
            <header class="top-nav">
                 <button id="menu-toggle" class="menu-toggle-btn">&#9776;</button>
                <h3><?php echo e($pageTitle ?? 'Admin Dashboard'); ?></h3>
                <span>Welcome, <?php echo e($adminUser['name']); ?></span>
            </header>
            <main class="content-area">
