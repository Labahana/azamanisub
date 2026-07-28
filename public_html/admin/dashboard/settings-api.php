<?php

declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/config/autoload.php';

Security::initSession();
Auth::requireAdmin();

$message = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    Security::requireCsrf();
    save_setting('api', [
        'reseller_enabled'  => isset($_POST['reseller_enabled']),
        'rate_limit'        => (int) ($_POST['rate_limit'] ?? RATE_LIMIT_DEFAULT),
        'jwt_ttl_hours'     => (int) ($_POST['jwt_ttl_hours'] ?? 24),
        'airtime_discount'  => max(0, min(100, (float) ($_POST['airtime_discount'] ?? 0))),
    ]);
    $message = 'API settings saved.';
}

$settings = setting('api', [
    'reseller_enabled' => true,
    'rate_limit'       => RATE_LIMIT_DEFAULT,
    'jwt_ttl_hours'    => 24,
    'airtime_discount' => 0,
]);

$activeNav         = 'settings';
$settingsActiveKey = 'api';
$pageTitle         = 'API';

require dirname(__DIR__) . '/includes/header.php';
?>
<div class="settings-hub max-w-lg">
    <?php require dirname(__DIR__) . '/includes/settings-back.php'; ?>
    <?php if ($message): ?><p class="text-green-600 text-sm mb-4"><?= e($message) ?></p><?php endif; ?>
    <div class="glass-card p-6">
        <form method="post" class="space-y-4">
            <?= Security::csrfField() ?>
            <label class="flex items-center gap-2 text-sm text-slate-700">
                <input type="checkbox" name="reseller_enabled" <?= !empty($settings['reseller_enabled']) ? 'checked' : '' ?>>
                Reseller API keys enabled
            </label>
            <div>
                <label class="text-sm text-slate-500 font-medium">Rate limit (requests per minute)</label>
                <input type="number" name="rate_limit" value="<?= (int) ($settings['rate_limit'] ?? 60) ?>" class="input-field mt-1">
            </div>
            <div>
                <label class="text-sm text-slate-500 font-medium">JWT TTL (hours)</label>
                <input type="number" name="jwt_ttl_hours" value="<?= (int) ($settings['jwt_ttl_hours'] ?? 24) ?>" class="input-field mt-1">
            </div>
            <div>
                <label class="text-sm text-slate-500 font-medium">Reseller airtime discount (%)</label>
                <input type="number" name="airtime_discount" min="0" max="100" step="0.01"
                       value="<?= e((string) ($settings['airtime_discount'] ?? 0)) ?>" class="input-field mt-1">
                <p class="text-xs text-slate-500 mt-1">Applied to API key airtime purchases (wholesale channel).</p>
            </div>
            <p class="text-xs text-slate-500">API docs: <a href="<?= url('docs/api.php') ?>" class="text-indigo-600 hover:underline" target="_blank" rel="noopener">docs/api.php</a></p>
            <button class="btn-primary">Save</button>
        </form>
    </div>
</div>
<?php require dirname(__DIR__) . '/includes/footer.php';
