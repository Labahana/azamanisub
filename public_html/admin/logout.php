<?php
require_once '../config/config.php';
require_once '../config/autoload.php';
require_once '../includes/helpers.php';


$auth = new Auth();
$auth->logout();

redirect('admin/index.php');
