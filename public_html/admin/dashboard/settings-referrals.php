<?php

declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/config/autoload.php';

Security::initSession();
Auth::requireAdmin();

$message = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    Security::requireCsrf();
    save_setting('referral', [
        'enabled'        => isset($_POST['enabled']),
        'bonus_percent'  => Security::sanitizeFloat($_POST['bonus_percent'] ?? 2),
        'min_funding'    => Security::sanitizeFloat($_POST['min_funding'] ?? 500),
    ]);
    save_setting('referral_bonus_percent', Security::sanitizeFloat($_POST['bonus_percent'] ?? 2));
    $message = 'Referral settings saved.';
}

$settings = setting('referral', [
    'enabled' => REFERRAL_ENABLED,
    'bonus_percent' => REFERRAL_BONUS_PERCENT,
    'min_funding' => 500,
]);

$activeNav         = 'settings';
$settingsActiveKey = 'referrals';
$pageTitle         = 'Referrals';

require dirname(__DIR__) . '/includes/header.php';
?>
<div class="settings-hub max-w-lg">
    <?php require dirname(__DIR__) . '/includes/settings-back.php'; ?>
    <?php if ($message): ?><p class="text-green-600 text-sm mb-4"><?= e($message) ?></p><?php endif; ?>
    <div class="glass-card p-6">
        <form method="post" class="space-y-4">
            <?= Security::csrfField() ?>
            <label class="flex items-center gap-2 text-sm text-slate-700">
                <input type="checkbox" name="enabled" <?= !empty($settings['enabled']) ? 'checked' : '' ?>>
                Referral program enabled
            </label>
            <div>
                <label class="text-sm text-slate-500 font-medium">Bonus percent on referred funding</label>
                <input type="number" step="0.1" name="bonus_percent" value="<?= e((string) ($settings['bonus_percent'] ?? 2)) ?>" class="input-field mt-1">
            </div>
            <div>
                <label class="text-sm text-slate-500 font-medium">Minimum funding to trigger bonus (₦)</label>
                <input type="number" name="min_funding" value="<?= e((string) ($settings['min_funding'] ?? 500)) ?>" class="input-field mt-1">
            </div>
            <button class="btn-primary">Save</button>
        </form>
    </div>
</div>
<?php require dirname(__DIR__) . '/includes/footer.php';
