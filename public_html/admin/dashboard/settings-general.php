<?php

declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/config/autoload.php';

Security::initSession();
Auth::requireAdmin();

$message = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    Security::requireCsrf();
    save_setting('app', [
        'name'              => Security::sanitizeString($_POST['app_name'] ?? APP_NAME),
        'maintenance_mode'  => isset($_POST['maintenance_mode']),
        'min_funding'       => Security::sanitizeFloat($_POST['min_funding'] ?? MIN_FUNDING_AMOUNT),
        'max_funding'       => Security::sanitizeFloat($_POST['max_funding'] ?? MAX_FUNDING_AMOUNT),
    ]);
    $message = 'General settings saved.';
}

$settings = setting('app', [
    'name' => APP_NAME,
    'maintenance_mode' => false,
    'min_funding' => MIN_FUNDING_AMOUNT,
    'max_funding' => MAX_FUNDING_AMOUNT,
]);

$activeNav          = 'settings';
$settingsActiveKey  = 'general';
$pageTitle          = 'General';

require dirname(__DIR__) . '/includes/header.php';
?>
<div class="settings-hub max-w-lg">
    <?php require dirname(__DIR__) . '/includes/settings-back.php'; ?>
    <?php if ($message): ?><p class="text-green-600 text-sm mb-4"><?= e($message) ?></p><?php endif; ?>
    <div class="glass-card p-6">
        <form method="post" class="space-y-4">
            <?= Security::csrfField() ?>
            <div>
                <label class="text-sm text-slate-500 font-medium">App name</label>
                <input name="app_name" class="input-field mt-1" value="<?= e($settings['name'] ?? APP_NAME) ?>">
            </div>
            <label class="flex items-center gap-2 text-sm text-slate-700">
                <input type="checkbox" name="maintenance_mode" <?= !empty($settings['maintenance_mode']) ? 'checked' : '' ?>>
                Maintenance mode
            </label>
            <div>
                <label class="text-sm text-slate-500 font-medium">Min funding (₦)</label>
                <input type="number" name="min_funding" class="input-field mt-1" value="<?= e((string) ($settings['min_funding'] ?? MIN_FUNDING_AMOUNT)) ?>">
            </div>
            <div>
                <label class="text-sm text-slate-500 font-medium">Max funding (₦)</label>
                <input type="number" name="max_funding" class="input-field mt-1" value="<?= e((string) ($settings['max_funding'] ?? MAX_FUNDING_AMOUNT)) ?>">
            </div>
            <button class="btn-primary">Save</button>
        </form>
    </div>
</div>
<?php require dirname(__DIR__) . '/includes/footer.php';
