<?php

declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/config/autoload.php';

Security::initSession();
Auth::requireAdmin();

$pdo = Database::getInstance();
$networks = active_networks($pdo);
$apiProviders = api_providers_for_service($pdo, 'data');

$planTypes = [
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

        $stmt = $pdo->prepare(
            'INSERT INTO data_plans
             (name, network, api_provider_id, size, validity, price, api_price, category, variation_code, service_id, is_active)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
        );
        $stmt->execute([
            $name,
            $network,
            $providerId,
            $size,
            $validity !== '' ? $validity : null,
            $userPrice,
            $apiPrice,
            $category,
            $apiPlanId,
            $serviceId,
            $isActive,
        ]);

        cache_forget("data_plans:{$network}");
        flash('success', 'Data plan added successfully.');
        redirect(url('admin/dashboard/data-plans.php'));
    }
}

$activeNav = 'data-plans';
$pageTitle = 'Add Data Plan';

require dirname(__DIR__) . '/includes/header.php';
?>
<div class="mb-6">
    <a href="<?= url('admin/dashboard/data-plans.php') ?>" class="text-sm text-indigo-600 hover:underline">← Back to Data Plans</a>
</div>

<div class="glass-card p-5 md:p-6 max-w-xl">
    <h2 class="font-semibold text-lg mb-5">New Data Plan</h2>
    <?php if ($error): ?><p class="text-red-600 text-sm mb-4"><?= e($error) ?></p><?php endif; ?>

    <form method="post" class="space-y-4">
        <?= Security::csrfField() ?>

        <div>
            <label class="text-sm text-slate-500 font-medium">Network</label>
            <select name="network" required class="input-field mt-1">
                <?php foreach ($networks as $n): ?>
                    <option value="<?= e($n['slug']) ?>" <?= (($_POST['network'] ?? '') === $n['slug']) ? 'selected' : '' ?>>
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
                    <option value="<?= (int) $p['id'] ?>" <?= ((int) ($_POST['api_provider_id'] ?? 0) === (int) $p['id']) ? 'selected' : '' ?>>
                        <?= e($p['name']) ?> (<?= e($p['slug']) ?>)
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div>
            <label class="text-sm text-slate-500 font-medium">Plan Name</label>
            <input name="name" required class="input-field mt-1" placeholder="e.g., 1.5GB - 30 Days"
                   value="<?= e($_POST['name'] ?? '') ?>">
        </div>

        <div>
            <label class="text-sm text-slate-500 font-medium">Plan Type</label>
            <select name="category" required class="input-field mt-1">
                <option value="">-- Select Plan Type --</option>
                <?php foreach ($planTypes as $value => $label): ?>
                    <option value="<?= e($value) ?>" <?= (($_POST['category'] ?? '') === $value) ? 'selected' : '' ?>>
                        <?= e($label) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div>
            <label class="text-sm text-slate-500 font-medium">User Price (₦)</label>
            <input name="user_price" type="number" step="0.01" min="0" required class="input-field mt-1"
                   value="<?= e($_POST['user_price'] ?? '') ?>">
        </div>

        <div>
            <label class="text-sm text-slate-500 font-medium">API Price (₦)</label>
            <input name="api_price" type="number" step="0.01" min="0" class="input-field mt-1"
                   value="<?= e($_POST['api_price'] ?? '') ?>">
            <p class="text-xs text-slate-400 mt-1">Leave empty to use User Price</p>
        </div>

        <div>
            <label class="text-sm text-slate-500 font-medium">API Plan ID</label>
            <input name="api_plan_id" required class="input-field mt-1"
                   placeholder="The ID from the API provider"
                   value="<?= e($_POST['api_plan_id'] ?? '') ?>">
        </div>

        <div>
            <label class="text-sm text-slate-500 font-medium">Validity</label>
            <input name="validity" class="input-field mt-1" placeholder="e.g., 30 Days"
                   value="<?= e($_POST['validity'] ?? '') ?>">
        </div>

        <div>
            <label class="text-sm text-slate-500 font-medium">Status</label>
            <select name="status" class="input-field mt-1">
                <option value="active" <?= (($_POST['status'] ?? 'active') === 'active') ? 'selected' : '' ?>>Active</option>
                <option value="inactive" <?= (($_POST['status'] ?? '') === 'inactive') ? 'selected' : '' ?>>Inactive</option>
            </select>
        </div>

        <div class="flex gap-3 pt-2">
            <button type="submit" class="btn-primary">Save Plan</button>
            <a href="<?= url('admin/dashboard/data-plans.php') ?>" class="btn-secondary">Cancel</a>
        </div>
    </form>
</div>
<?php require dirname(__DIR__) . '/includes/footer.php';
