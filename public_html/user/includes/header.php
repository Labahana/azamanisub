<?php
// This file is included in all user-facing dashboard pages.

// Initialize session and load dependencies if not already done.
// This check prevents re-declaring functions and constants.
if (!defined('APP_RUNNING')) {
    require_once '../config/config.php';
    require_once '../config/constants.php';
    require_once '../config/autoload.php';
    require_once '../includes/helpers.php';
}

// Start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Check for login status. If not logged in, redirect to login page.
if (!Auth::isLoggedIn()) {
    redirect('auth/login.php');
}

// Get current user's data to display in the header.
$auth = new Auth();
$currentUser = enrich_user_kyc($auth->user());

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo isset($pageTitle) ? e($pageTitle) . ' - ' : ''; ?><?php echo e(SITE_NAME); ?></title>
    <link rel="stylesheet" href="<?php echo e(url('assets/css/user-dashboard.css')); ?>">
    <link rel="stylesheet" href="<?php echo e(url('assets/css/toast.css')); ?>">
    <link rel="stylesheet" href="<?php echo e(url('assets/css/confirm-modal.css')); ?>">
    <link rel="stylesheet" href="<?php echo e(url('assets/css/funding-card.css')); ?>">
    <link rel="icon" type="image/jpeg" href="<?php echo e(url('assets/images/logo.jpg')); ?>">
</head>
<body>
    <div class="dashboard-container">
        <!-- Sidebar -->
        <?php include 'sidebar.php'; ?>

        <div class="main-content">
            <header class="top-nav">
                <button id="menu-toggle" class="menu-toggle-btn">
                    &#9776; <!-- Hamburger Icon -->
                </button>
                <div class="user-profile">
                    <span>Welcome, <?php echo e($currentUser['first_name']); ?></span>
                    <a href="<?php echo e(url('user/profile.php')); ?>">
                        <img src="<?php echo e(url('assets/images/default-avatar.svg')); ?>" alt="User Avatar" class="avatar">
                    </a>
                </div>
            </header>

            <main class="content-area">
                <!-- Page content will be loaded here -->
