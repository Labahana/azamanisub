<?php
// Initialize session and load dependencies
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once '../config/config.php';
require_once '../config/constants.php';
require_once '../config/autoload.php';
require_once '../includes/helpers.php';

$auth = new Auth();
$auth->logout();

redirect('auth/login.php');
