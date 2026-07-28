<?php
/**
 * Terms of Service — azamanisub
 */
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/config/constants.php';
require_once __DIR__ . '/config/autoload.php';
require_once __DIR__ . '/includes/helpers.php';

$siteName = defined('SITE_NAME') ? SITE_NAME : 'azamanisub';
$support = function_exists('support_contacts') ? support_contacts() : ['email' => ''];
$supportEmail = !empty($support['email']) ? $support['email'] : 'support@azamanisub.com.ng';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Terms of Service - <?php echo e($siteName); ?></title>
    <style>
        body { font-family: Arial, sans-serif; margin: 0; background: #f8fafc; color: #0f172a; }
        .wrap { max-width: 900px; margin: 0 auto; padding: 32px 20px 56px; }
        .muted { color: #475569; margin-bottom: 24px; }
        .card { background: #fff; border: 1px solid #e2e8f0; border-radius: 12px; padding: 20px; margin-bottom: 16px; }
        ul { padding-left: 20px; }
        a { color: #2563eb; }
    </style>
</head>
<body>
<div class="wrap">
    <h1>Terms of Service</h1>
    <p class="muted">Last updated: <?php echo date('F j, Y'); ?></p>
    <div class="card">
        <p>By creating an account or using <?php echo e($siteName); ?> (website or mobile app), you agree to these Terms of Service.</p>
    </div>
    <div class="card">
        <h2>Services</h2>
        <p>We provide digital services including airtime, data, cable TV, electricity payments, and related VTU products in Nigeria.</p>
    </div>
    <div class="card">
        <h2>Accounts</h2>
        <ul>
            <li>Provide accurate registration details and keep your password and PIN confidential.</li>
            <li>You may delete your account anytime (wallet must be ₦0.00). See <a href="<?php echo e(url('delete-account.php')); ?>">Delete Account</a>.</li>
            <li>We may suspend accounts involved in fraud or abuse.</li>
        </ul>
    </div>
    <div class="card">
        <h2>Payments</h2>
        <p>Successful provider deliveries are final. Failed transactions may be refunded to your wallet after verification.</p>
    </div>
    <div class="card">
        <h2>Privacy</h2>
        <p>Your use is also governed by our <a href="<?php echo e(url('privacy-policy.php')); ?>">Privacy Policy</a>.</p>
    </div>
    <div class="card">
        <h2>Contact</h2>
        <p><a href="mailto:<?php echo e($supportEmail); ?>"><?php echo e($supportEmail); ?></a> · <a href="<?php echo e(url('support.php')); ?>">Support</a></p>
    </div>
</div>
</body>
</html>
