<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/config/constants.php';
require_once __DIR__ . '/config/autoload.php';
require_once __DIR__ . '/includes/helpers.php';
$siteName = defined('SITE_NAME') ? SITE_NAME : 'azamanisub';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Support - <?php echo e($siteName); ?></title>
    <meta name="description" content="Customer support contacts for <?php echo e($siteName); ?>.">
    <style>
        body { font-family: Arial, sans-serif; margin: 0; background: #f8fafc; color: #0f172a; }
        .wrap { max-width: 780px; margin: 0 auto; padding: 32px 20px 56px; }
        h1 { margin-bottom: 8px; }
        .muted { color: #475569; margin-bottom: 24px; }
        .card { background: #fff; border: 1px solid #e2e8f0; border-radius: 12px; padding: 20px; margin-bottom: 14px; }
        a { color: #2563eb; }
    </style>
</head>
<body>
<div class="wrap">
    <h1>Customer Support</h1>
    <p class="muted">Need help with transactions, account access, or app issues? Contact us:</p>

    <div class="card">
        <h3>Email</h3>
        <p><a href="mailto:support@azamanisub.com.ng">support@azamanisub.com.ng</a></p>
    </div>

    <div class="card">
        <h3>Phone</h3>
        <p><a href="tel:08012345678">08012345678</a></p>
    </div>

    <div class="card">
        <h3>WhatsApp</h3>
        <p><a href="https://wa.me/2348074084402" target="_blank" rel="noopener">+234 807 408 4402</a></p>
    </div>

    <div class="card">
        <h3>Support Hours</h3>
        <p>Monday - Sunday: 24/7 (response times may vary).</p>
    </div>
</div>
</body>
</html>
