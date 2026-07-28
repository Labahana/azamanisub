<?php
/**
 * Privacy Policy — Play Store / Data Safety aligned.
 */
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/config/constants.php';
require_once __DIR__ . '/config/autoload.php';
require_once __DIR__ . '/includes/helpers.php';

$siteName = defined('SITE_NAME') ? SITE_NAME : 'Smiemiesub';
$support = support_contacts();
$supportEmail = $support['email'] !== '' ? $support['email'] : 'support@smiemiesub.com.ng';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Privacy Policy - <?php echo e($siteName); ?></title>
    <meta name="description" content="Privacy Policy for <?php echo e($siteName); ?> mobile app and web platform.">
    <style>
        body { font-family: Arial, sans-serif; margin: 0; background: #f8fafc; color: #0f172a; }
        .wrap { max-width: 900px; margin: 0 auto; padding: 32px 20px 56px; }
        h1, h2 { line-height: 1.3; }
        h1 { margin-bottom: 8px; }
        .muted { color: #475569; margin-bottom: 24px; }
        .card { background: #fff; border: 1px solid #e2e8f0; border-radius: 12px; padding: 20px; margin-bottom: 16px; }
        ul { padding-left: 20px; }
        a { color: #2563eb; }
    </style>
</head>
<body>
<div class="wrap">
    <h1>Privacy Policy</h1>
    <p class="muted">Last updated: <?php echo date('F j, Y'); ?></p>

    <div class="card">
        <p>This Privacy Policy explains how <?php echo e($siteName); ?> ("we", "our", "us") collects, uses, and protects your information when you use our Android app and website (<?php echo e(defined('PRODUCTION_URL') ? PRODUCTION_URL : 'https://smiemiesub.com.ng'); ?>).</p>
    </div>

    <div class="card">
        <h2>Information We Collect</h2>
        <ul>
            <li><strong>Account information:</strong> name, email address, phone number, and password (stored hashed).</li>
            <li><strong>Transaction details:</strong> purchases, wallet funding, service type, amounts, and references.</li>
            <li><strong>KYC / government ID:</strong> BVN or NIN when you choose to verify identity for wallet funding features. This is used only to meet provider and regulatory requirements.</li>
            <li><strong>Technical and security data:</strong> authentication tokens, device/app unlock settings, login attempts, and IP-related security logs.</li>
            <li><strong>Contacts:</strong> only when you explicitly open the device contact picker on supported screens (for example airtime/data). We do not upload your full contact book.</li>
            <li><strong>Biometrics:</strong> we store only whether biometric unlock is enabled on your device. Fingerprint/face templates stay on your device and are never sent to our servers.</li>
        </ul>
        <p>We do not use advertising SDKs and do not collect Advertising ID for ads.</p>
    </div>

    <div class="card">
        <h2>How We Use Information</h2>
        <ul>
            <li>Provide VTU, internet, bill payment, and related services.</li>
            <li>Authenticate users and secure accounts.</li>
            <li>Process transactions and show history.</li>
            <li>Complete KYC checks required by payment partners.</li>
            <li>Customer support and important service notices.</li>
            <li>Prevent fraud and enforce platform security.</li>
        </ul>
    </div>

    <div class="card">
        <h2>Data Sharing</h2>
        <p>We do not sell personal data. We may share necessary information with payment gateways, telecom/service providers, and KYC/identity partners solely to complete requested transactions, and when required by law or to protect against fraud.</p>
    </div>

    <div class="card">
        <h2>Data Retention</h2>
        <ul>
            <li>Active account data is kept while your account remains open.</li>
            <li>After account deletion, personal identifiers are anonymized or removed. Transaction records may be retained in anonymized form for accounting, dispute resolution, and legal obligations (typically up to several years as required for financial records in Nigeria).</li>
            <li>Security logs are retained for a limited period for fraud investigation.</li>
        </ul>
    </div>

    <div class="card">
        <h2>Account Deletion</h2>
        <p>You can delete your account at any time:</p>
        <ul>
            <li><strong>App:</strong> Profile → Settings → Delete account (password required).</li>
            <li><strong>Website:</strong> Sign in → <a href="<?php echo e(url('user/delete-account.php')); ?>">Delete Account</a>, or follow <a href="<?php echo e(url('delete-account.php')); ?>">these instructions</a>.</li>
        </ul>
        <p>Your wallet must be ₦0.00 before deletion. Deletion anonymizes personal data and permanently disables sign-in.</p>
    </div>

    <div class="card">
        <h2>Security</h2>
        <p>We apply technical and organizational measures to protect your data (encryption in transit via HTTPS, hashed passwords, access controls). You are responsible for keeping your password, PIN, and device unlock methods confidential.</p>
    </div>

    <div class="card">
        <h2>Children</h2>
        <p><?php echo e($siteName); ?> is not directed at children under 13. We do not knowingly collect personal information from children.</p>
    </div>

    <div class="card">
        <h2>Your Choices</h2>
        <ul>
            <li>Update profile information in your account.</li>
            <li>Enable or disable biometric unlock in app settings.</li>
            <li>Delete your account as described above.</li>
            <li>Contact us for privacy questions or data assistance.</li>
        </ul>
    </div>

    <div class="card">
        <h2>Contact</h2>
        <p>
            For privacy questions or requests, contact
            <a href="mailto:<?php echo e($supportEmail); ?>"><?php echo e($supportEmail); ?></a>
            or visit our <a href="<?php echo e(url('support.php')); ?>">Support page</a>.
            <?php if (!empty($support['whatsapp_link'])): ?>
                WhatsApp: <a href="<?php echo e($support['whatsapp_link']); ?>" target="_blank" rel="noopener">Chat with us</a>.
            <?php endif; ?>
        </p>
        <p>
            <a href="<?php echo e(url('terms-of-service.php')); ?>">Terms of Service</a>
            ·
            <a href="<?php echo e(url('delete-account.php')); ?>">Delete Account</a>
        </p>
    </div>
</div>
</body>
</html>
