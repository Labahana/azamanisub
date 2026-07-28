<?php
/**
 * Public account deletion instructions (App Store / Play Console URL).
 * https://azamanisub.com.ng/delete-account.php
 */
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/config/constants.php';
require_once __DIR__ . '/config/autoload.php';
require_once __DIR__ . '/includes/helpers.php';

$siteName = defined('SITE_NAME') ? SITE_NAME : 'azamanisub';
$support = function_exists('support_contacts') ? support_contacts() : ['email' => '', 'whatsapp_link' => ''];
$isLoggedIn = class_exists('Auth') && Auth::isLoggedIn();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Delete Account - <?php echo e($siteName); ?></title>
    <style>
        body { font-family: Arial, sans-serif; margin: 0; background: #f8fafc; color: #0f172a; }
        .wrap { max-width: 900px; margin: 0 auto; padding: 32px 20px 56px; }
        .muted { color: #475569; margin-bottom: 24px; }
        .card { background: #fff; border: 1px solid #e2e8f0; border-radius: 12px; padding: 20px; margin-bottom: 16px; }
        a { color: #2563eb; }
        .btn { display: inline-block; margin-top: 8px; padding: 12px 18px; background: #b91c1c; color: #fff; text-decoration: none; border-radius: 8px; font-weight: 600; }
        .btn.secondary { background: #0f172a; }
    </style>
</head>
<body>
<div class="wrap">
    <h1>Delete your <?php echo e($siteName); ?> account</h1>
    <p class="muted">Apple App Store and Google Play require a clear way to delete your account.</p>

    <div class="card">
        <h2>Before you delete</h2>
        <ul>
            <li>Wallet balance must be <strong>₦0.00</strong>.</li>
            <li>Personal data is anonymized; sign-in is permanently disabled.</li>
            <li>Transaction history may be kept in anonymized form for accounting.</li>
        </ul>
    </div>

    <div class="card">
        <h2>Option 1 — Mobile app (iOS / Android)</h2>
        <ol>
            <li>Open the <?php echo e($siteName); ?> app and sign in.</li>
            <li>Go to <strong>Profile → Settings</strong>.</li>
            <li>Tap <strong>Delete account</strong>, enter your password, and confirm.</li>
        </ol>
    </div>

    <div class="card">
        <h2>Option 2 — Website</h2>
        <?php if ($isLoggedIn): ?>
            <a class="btn" href="<?php echo e(url('user/delete-account.php')); ?>">Delete my account</a>
        <?php else: ?>
            <ol>
                <li><a href="<?php echo e(url('auth/login.php')); ?>">Sign in</a>.</li>
                <li>Open <a href="<?php echo e(url('user/delete-account.php')); ?>">Delete Account</a>.</li>
            </ol>
            <a class="btn secondary" href="<?php echo e(url('auth/login.php')); ?>">Sign in to delete</a>
        <?php endif; ?>
    </div>

    <div class="card">
        <p>
            Help:
            <?php if (!empty($support['email'])): ?>
                <a href="mailto:<?php echo e($support['email']); ?>"><?php echo e($support['email']); ?></a>
            <?php else: ?>
                <a href="<?php echo e(url('support.php')); ?>">Support</a>
            <?php endif; ?>
            · <a href="<?php echo e(url('privacy-policy.php')); ?>">Privacy</a>
            · <a href="<?php echo e(url('terms-of-service.php')); ?>">Terms</a>
        </p>
    </div>
</div>
</body>
</html>
