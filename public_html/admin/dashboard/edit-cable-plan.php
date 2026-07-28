<?php

declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/config/autoload.php';

Security::initSession();
Auth::requireAdmin();

$pdo = Database::getInstance();
$id  = Security::sanitizeInt($_GET['id'] ?? 0);

$stmt = $pdo->prepare('SELECT * FROM cable_plans WHERE id = ? LIMIT 1');
$stmt->execute([$id]);
$plan = $stmt->fetch();

if (!$plan) {
    flash('error', 'Cable plan not found.');
    redirect(url('admin/dashboard/cable-plans.php'));
}

$cableNetworks = ['dstv' => 'DStv', 'gotv' => 'GOtv', 'startimes' => 'StarTimes', 'showmax' => 'Showmax'];
$apiProviders  = api_providers_for_service($pdo, 'cable');
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    Security::requireCsrf();

    $provider    = strtolower(Security::sanitizeString($_POST['provider'] ?? ''));
    $providerId  = Security::sanitizeInt($_POST['api_provider_id'] ?? 0) ?: null;
    $name        = Security::sanitizeString($_POST['name'] ?? '');
    $userPrice   = Security::sanitizeFloat($_POST['user_price'] ?? 0);
    $apiPriceRaw = trim((string) ($_POST['api_price'] ?? ''));
    $apiPlanId   = Security::sanitizeString($_POST['api_plan_id'] ?? '');
    $isActive    = ($_POST['status'] ?? 'active') === 'active' ? 1 : 0;

    if (!$provider || !$name || $userPrice <= 0 || !$apiPlanId) {
        $error = 'Please fill in all required fields.';
    } elseif ($providerId && ($providerError = validate_api_provider_for_service($pdo, $providerId, 'cable'))) {
        $error = $providerError;
    } else {
        $apiPrice  = $apiPriceRaw !== '' ? Security::sanitizeFloat($apiPriceRaw) : $userPrice;
        $serviceId = $provider;

        $pdo->prepare(
            'UPDATE cable_plans SET provider = ?, api_provider_id = ?, name = ?, price = ?, api_price = ?,
             variation_code = ?, service_id = ?, is_active = ? WHERE id = ?'
        )->execute([$provider, $providerId, $name, $userPrice, $apiPrice, $apiPlanId, $serviceId, $isActive, $id]);

        if (is_ajax()) {
            json_response(true, 'Cable plan updated successfully.', 200);
        }
        flash('success', 'Cable plan updated successfully.');
        redirect(url('admin/dashboard/cable-plans.php'));
    }

    if (is_ajax()) {
        json_response(false, $error ?: 'Update failed.', 422);
    }
}

$activeNav = 'cable-plans';
$pageTitle = 'Edit Cable Plan';

require dirname(__DIR__) . '/includes/header.php';
?>
<div class="mb-6">
    <a href="<?= url('admin/dashboard/cable-plans.php') ?>" class="text-sm text-indigo-600 hover:underline">← Back to Cable Plans</a>
</div>

<div class="glass-card p-5 md:p-6 max-w-xl">
    <h2 class="font-semibold text-lg mb-5">Edit Cable Plan</h2>
    <?php if ($error && !is_ajax()): ?><p class="text-red-600 text-sm mb-4"><?= e($error) ?></p><?php endif; ?>

    <form data-ajax-form method="post" data-reload
          data-confirm-title="Save Cable Plan"
          data-confirm-message="Save changes to “<?= e($plan['name']) ?>”?"
          class="space-y-4">
        <?= Security::csrfField() ?>

        <div>
            <label class="text-sm text-slate-500 font-medium">Cable Network</label>
            <select name="provider" required class="input-field mt-1">
                <?php foreach ($cableNetworks as $slug => $label): ?>
                    <option value="<?= e($slug) ?>" <?= ($plan['provider'] === $slug) ? 'selected' : '' ?>><?= e($label) ?></option>
                <?php endforeach; ?>
            </select>
        </div>

        <div>
            <label class="text-sm text-slate-500 font-medium">API Provider</label>
            <select name="api_provider_id" class="input-field mt-1">
                <option value="">-- Select Provider --</option>
                <?php foreach ($apiProviders as $p): ?>
                    <option value="<?= (int) $p['id'] ?>" <?= ((int) ($plan['api_provider_id'] ?? 0) === (int) $p['id']) ? 'selected' : '' ?>>
                        <?= e($p['name']) ?> (<?= e($p['slug']) ?>)
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div>
            <label class="text-sm text-slate-500 font-medium">Plan Name</label>
            <input name="name" required class="input-field mt-1" value="<?= e($plan['name']) ?>">
        </div>

        <div>
            <label class="text-sm text-slate-500 font-medium">User Price (₦)</label>
            <input name="user_price" type="number" step="0.01" min="0" required class="input-field mt-1" value="<?= e($plan['price']) ?>">
        </div>

        <div>
            <label class="text-sm text-slate-500 font-medium">API Price (₦)</label>
            <input name="api_price" type="number" step="0.01" min="0" class="input-field mt-1" value="<?= e($plan['api_price'] ?? $plan['price']) ?>">
        </div>

        <div>
            <label class="text-sm text-slate-500 font-medium">API Plan ID</label>
            <input name="api_plan_id" required class="input-field mt-1" value="<?= e($plan['variation_code']) ?>">
        </div>

        <div>
            <label class="text-sm text-slate-500 font-medium">Status</label>
            <select name="status" class="input-field mt-1">
                <option value="active" <?= $plan['is_active'] ? 'selected' : '' ?>>Active</option>
                <option value="inactive" <?= !$plan['is_active'] ? 'selected' : '' ?>>Inactive</option>
            </select>
        </div>

        <div class="flex gap-3 pt-2">
            <button type="submit" class="btn-primary">Save Changes</button>
            <a href="<?= url('admin/dashboard/cable-plans.php') ?>" class="btn-secondary">Cancel</a>
        </div>
    </form>
</div>
<?php require dirname(__DIR__) . '/includes/footer.php';
