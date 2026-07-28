<?php

declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/config/autoload.php';

Security::initSession();
Auth::requireAdmin();

$pdo = Database::getInstance();
$id  = Security::sanitizeInt($_GET['id'] ?? 0);

$stmt = $pdo->prepare('SELECT * FROM electricity_plans WHERE id = ? LIMIT 1');
$stmt->execute([$id]);
$plan = $stmt->fetch();

if (!$plan) {
    flash('error', 'Electricity plan not found.');
    redirect(url('admin/dashboard/electricity-plans.php'));
}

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
        $pdo->prepare(
            'UPDATE electricity_plans SET name = ?, service_id = ?, api_provider_id = ?, min_amount = ?, is_active = ? WHERE id = ?'
        )->execute([$name, $serviceId, $providerId, $minAmount, $isActive, $id]);

        if (is_ajax()) {
            json_response(true, 'Electricity plan updated successfully.', 200);
        }
        flash('success', 'Electricity plan updated successfully.');
        redirect(url('admin/dashboard/electricity-plans.php'));
    }

    if (is_ajax()) {
        json_response(false, $error ?: 'Update failed.', 422);
    }
}

$activeNav = 'electricity-plans';
$pageTitle = 'Edit Electricity Plan';

require dirname(__DIR__) . '/includes/header.php';
?>
<div class="mb-6">
    <a href="<?= url('admin/dashboard/electricity-plans.php') ?>" class="text-sm text-indigo-600 hover:underline">← Back to Electricity</a>
</div>

<div class="glass-card p-5 md:p-6 max-w-xl">
    <h2 class="font-semibold text-lg mb-5">Edit Electricity Disco</h2>
    <?php if ($error && !is_ajax()): ?><p class="text-red-600 text-sm mb-4"><?= e($error) ?></p><?php endif; ?>

    <form data-ajax-form method="post" data-reload
          data-confirm-title="Save Electricity Plan"
          data-confirm-message="Save changes to “<?= e($plan['name']) ?>”?"
          class="space-y-4">
        <?= Security::csrfField() ?>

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
            <label class="text-sm text-slate-500 font-medium">Disco Name</label>
            <input name="name" required class="input-field mt-1" value="<?= e($plan['name']) ?>">
        </div>

        <div>
            <label class="text-sm text-slate-500 font-medium">Provider Code</label>
            <input name="service_id" required class="input-field mt-1" value="<?= e($plan['service_id']) ?>">
        </div>

        <div>
            <label class="text-sm text-slate-500 font-medium">Minimum Amount (₦)</label>
            <input name="min_amount" type="number" step="0.01" min="0" required class="input-field mt-1" value="<?= e($plan['min_amount']) ?>">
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
            <a href="<?= url('admin/dashboard/electricity-plans.php') ?>" class="btn-secondary">Cancel</a>
        </div>
    </form>
</div>
<?php require dirname(__DIR__) . '/includes/footer.php';
