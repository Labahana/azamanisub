<?php

declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/config/autoload.php';

Security::initSession();
Auth::requireAdmin();

$pdo = Database::getInstance();
$apiProviders = api_providers_for_service($pdo, 'electricity');
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    Security::requireCsrf();

    $name       = Security::sanitizeString($_POST['name'] ?? '');
    $serviceId  = Security::sanitizeString($_POST['service_id'] ?? '');
    $providerId = Security::sanitizeInt($_POST['api_provider_id'] ?? 0) ?: null;
    $minAmount  = Security::sanitizeFloat($_POST['min_amount'] ?? 500);
    $isActive   = ($_POST['status'] ?? 'active') === 'active' ? 1 : 0;

    if ($name === '' || $serviceId === '' || $minAmount <= 0) {
        $error = 'Please fill in all required fields.';
    } elseif ($providerId && ($providerError = validate_api_provider_for_service($pdo, $providerId, 'electricity'))) {
        $error = $providerError;
    } else {
        $stmt = $pdo->prepare(
            'INSERT INTO electricity_plans (name, service_id, api_provider_id, min_amount, is_active)
             VALUES (?, ?, ?, ?, ?)'
        );
        $stmt->execute([$name, $serviceId, $providerId, $minAmount, $isActive]);
        flash('success', 'Electricity plan added successfully.');
        redirect(url('admin/dashboard/electricity-plans.php'));
    }
}

$activeNav = 'electricity-plans';
$pageTitle = 'Add Electricity Plan';

require dirname(__DIR__) . '/includes/header.php';
?>
<div class="mb-6">
    <a href="<?= url('admin/dashboard/electricity-plans.php') ?>" class="text-sm text-indigo-600 hover:underline">← Back to Electricity</a>
</div>

<div class="glass-card p-5 md:p-6 max-w-xl">
    <h2 class="font-semibold text-lg mb-5">New Electricity Disco</h2>
    <?php if ($error): ?><p class="text-red-600 text-sm mb-4"><?= e($error) ?></p><?php endif; ?>

    <form method="post" class="space-y-4">
        <?= Security::csrfField() ?>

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
            <label class="text-sm text-slate-500 font-medium">Disco Name</label>
            <input name="name" required class="input-field mt-1" placeholder="e.g. Ikeja Electric"
                   value="<?= e($_POST['name'] ?? '') ?>">
        </div>

        <div>
            <label class="text-sm text-slate-500 font-medium">Provider Code</label>
            <input name="service_id" required class="input-field mt-1" placeholder="e.g. ikedc"
                   value="<?= e($_POST['service_id'] ?? '') ?>">
            <p class="text-xs text-slate-400 mt-1">The provider_code from your API docs (e.g. ikedc, ekedc).</p>
        </div>

        <div>
            <label class="text-sm text-slate-500 font-medium">Minimum Amount (₦)</label>
            <input name="min_amount" type="number" step="0.01" min="0" value="<?= e($_POST['min_amount'] ?? '500') ?>" required class="input-field mt-1">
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
            <a href="<?= url('admin/dashboard/electricity-plans.php') ?>" class="btn-secondary">Cancel</a>
        </div>
    </form>
</div>
<?php require dirname(__DIR__) . '/includes/footer.php';
