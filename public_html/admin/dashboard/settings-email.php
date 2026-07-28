<?php

declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/config/autoload.php';

Security::initSession();
Auth::requireAdmin();

$message = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    Security::requireCsrf();
    save_setting('email', [
        'host'       => Security::sanitizeString($_POST['host'] ?? ''),
        'port'       => (int) ($_POST['port'] ?? 587),
        'username'   => Security::sanitizeString($_POST['username'] ?? ''),
        'encryption' => Security::sanitizeString($_POST['encryption'] ?? 'tls'),
        'from_name'  => Security::sanitizeString($_POST['from_name'] ?? APP_NAME),
        'from_email' => Security::sanitizeEmail($_POST['from_email'] ?? ''),
    ]);
    $message = 'Email settings saved (runtime still uses config.php env vars).';
}

$settings = setting('email', [
    'host' => MAIL_HOST,
    'port' => MAIL_PORT,
    'username' => MAIL_USERNAME,
    'encryption' => MAIL_ENCRYPTION,
    'from_name' => MAIL_FROM_NAME,
    'from_email' => MAIL_FROM_ADDRESS,
]);

$activeNav         = 'settings';
$settingsActiveKey = 'email';
$pageTitle         = 'Email';

require dirname(__DIR__) . '/includes/header.php';
?>
<div class="settings-hub max-w-lg">
    <?php require dirname(__DIR__) . '/includes/settings-back.php'; ?>
    <?php if ($message): ?><p class="text-green-600 text-sm mb-4"><?= e($message) ?></p><?php endif; ?>
    <div class="glass-card p-6">
        <form method="post" class="space-y-4">
            <?= Security::csrfField() ?>
            <div>
                <label class="text-sm text-slate-500 font-medium">SMTP host</label>
                <input name="host" class="input-field mt-1" placeholder="smtp.example.com" value="<?= e($settings['host'] ?? '') ?>">
            </div>
            <div>
                <label class="text-sm text-slate-500 font-medium">Port</label>
                <input name="port" type="number" class="input-field mt-1" value="<?= (int) ($settings['port'] ?? 587) ?>">
            </div>
            <div>
                <label class="text-sm text-slate-500 font-medium">Username</label>
                <input name="username" class="input-field mt-1" value="<?= e($settings['username'] ?? '') ?>">
            </div>
            <div>
                <label class="text-sm text-slate-500 font-medium">Encryption</label>
                <select name="encryption" class="input-field mt-1">
                    <option value="tls" <?= ($settings['encryption'] ?? '') === 'tls' ? 'selected' : '' ?>>TLS</option>
                    <option value="ssl" <?= ($settings['encryption'] ?? '') === 'ssl' ? 'selected' : '' ?>>SSL</option>
                </select>
            </div>
            <div>
                <label class="text-sm text-slate-500 font-medium">From name</label>
                <input name="from_name" class="input-field mt-1" value="<?= e($settings['from_name'] ?? '') ?>">
            </div>
            <div>
                <label class="text-sm text-slate-500 font-medium">From email</label>
                <input name="from_email" type="email" class="input-field mt-1" value="<?= e($settings['from_email'] ?? '') ?>">
            </div>
            <button class="btn-primary">Save</button>
        </form>
    </div>
</div>
<?php require dirname(__DIR__) . '/includes/footer.php';
