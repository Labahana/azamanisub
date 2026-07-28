<?php

declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/config/autoload.php';

Security::initSession();
Auth::requireAdmin();

$pdo = Database::getInstance();
$id  = Security::sanitizeInt($_GET['id'] ?? 0);

$stmt = $pdo->prepare('SELECT * FROM data_plans WHERE id = ? LIMIT 1');
$stmt->execute([$id]);
$plan = $stmt->fetch();

if (!$plan) {
    flash('error', 'Data plan not found.');
    redirect(url('admin/dashboard/data-plans.php'));
}

$networks     = active_networks($pdo);
$apiProviders = api_providers_for_service($pdo, 'data');
$planTypes    = [
    'direct'    => 'Direct Data',
    'sme'       => 'SME',
    'gifting'   => 'Gifting',
    'corporate' => 'Corporate',
];
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    Security::requireCsrf();

    $network      = strtolower(Security::sanitizeString($_POST['network'] ?? ''));
    $providerId   = Security::sanitizeInt($_POST['api_provider_id'] ?? 0) ?: null;
    $name         = Security::sanitizeString($_POST['name'] ?? '');
    $category     = Security::sanitizeString($_POST['category'] ?? '');
    $userPrice    = Security::sanitizeFloat($_POST['user_price'] ?? 0);
    $apiPriceRaw  = trim((string) ($_POST['api_price'] ?? ''));
    $apiPlanId    = Security::sanitizeString($_POST['api_plan_id'] ?? '');
    $validity     = Security::sanitizeString($_POST['validity'] ?? '');
    $isActive     = ($_POST['status'] ?? 'active') === 'active' ? 1 : 0;

    if (!$network || !$name || !$category || $userPrice <= 0 || !$apiPlanId) {
        $error = 'Please fill in all required fields.';
    } elseif ($providerId && ($providerError = validate_api_provider_for_service($pdo, $providerId, 'data'))) {
        $error = $providerError;
    } else {
        $apiPrice  = $apiPriceRaw !== '' ? Security::sanitizeFloat($apiPriceRaw) : $userPrice;
        $size      = extract_data_plan_size($name);
        $serviceId = $network;
        $oldNetwork = (string) $plan['network'];

        $stmt = $pdo->prepare(
            'UPDATE data_plans SET
             name = ?, network = ?, api_provider_id = ?, size = ?, validity = ?, price = ?, api_price = ?,
             category = ?, variation_code = ?, service_id = ?, is_active = ?
             WHERE id = ?'
        );
        $stmt->execute([
            $name, $network, $providerId, $size,
            $validity !== '' ? $validity : null,
            $userPrice, $apiPrice, $category, $apiPlanId, $serviceId, $isActive, $id,
        ]);

        cache_forget("data_plans:{$oldNetwork}");
        cache_forget("data_plans:{$network}");

        if (is_ajax()) {
            json_response(true, 'Data plan updated successfully.', 200);
        }
        flash('success', 'Data plan updated successfully.');
        redirect(url('admin/dashboard/data-plans.php'));
    }

    if (is_ajax()) {
        json_response(false, $error ?: 'Update failed.', 422);
    }
}

$activeNav = 'data-plans';
$pageTitle = 'Edit Data Plan';

require dirname(__DIR__) . '/includes/header.php';
?>
<div class="mb-6">
    <a href="<?= url('admin/dashboard/data-plans.php') ?>" class="text-sm text-indigo-600 hover:underline">← Back to Data Plans</a>
</div>

<div class="glass-card p-5 md:p-6 max-w-xl">
    <h2 class="font-semibold text-lg mb-5">Edit Data Plan</h2>
    <?php if ($error && !is_ajax()): ?><p class="text-red-600 text-sm mb-4"><?= e($error) ?></p><?php endif; ?>

    <form data-ajax-form method="post" data-reload
          data-confirm-title="Save Data Plan"
          data-confirm-message="Save changes to “<?= e($plan['name']) ?>”?"
          class="space-y-4">
        <?= Security::csrfField() ?>

        <div>
            <label class="text-sm text-slate-500 font-medium">Network</label>
            <select name="network" required class="input-field mt-1">
                <?php foreach ($networks as $n): ?>
                    <option value="<?= e($n['slug']) ?>" <?= ($plan['network'] === $n['slug']) ? 'selected' : '' ?>>
                        <?= e(network_label($n['slug'])) ?>
                    </option>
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
            <label class="text-sm text-slate-500 font-medium">Plan Type</label>
            <select name="category" required class="input-field mt-1">
                <?php foreach ($planTypes as $value => $label): ?>
                    <option value="<?= e($value) ?>" <?= ($plan['category'] === $value) ? 'selected' : '' ?>><?= e($label) ?></option>
                <?php endforeach; ?>
            </select>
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
            <label class="text-sm text-slate-500 font-medium">Validity</label>
            <input name="validity" class="input-field mt-1" value="<?= e($plan['validity'] ?? '') ?>">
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
            <a href="<?= url('admin/dashboard/data-plans.php') ?>" class="btn-secondary">Cancel</a>
        </div>
    </form>
</div>
<?php require dirname(__DIR__) . '/includes/footer.php';
