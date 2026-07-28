<?php

declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/config/autoload.php';

Security::initSession();
Auth::requireAdmin();

$pdo = Database::getInstance();
$id  = Security::sanitizeInt($_GET['id'] ?? 0);

$stmt = $pdo->prepare('SELECT * FROM exam_plans WHERE id = ? LIMIT 1');
$stmt->execute([$id]);
$plan = $stmt->fetch();

if (!$plan) {
    flash('error', 'Exam plan not found.');
    redirect(url('admin/dashboard/exam-pins.php'));
}

$apiProviders = api_providers_for_service($pdo, 'exam');
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    Security::requireCsrf();

    $providerId  = Security::sanitizeInt($_POST['api_provider_id'] ?? 0) ?: null;
    $name        = Security::sanitizeString($_POST['name'] ?? '');
    $examType    = strtolower(Security::sanitizeString($_POST['exam_type'] ?? ''));
    $userPrice   = Security::sanitizeFloat($_POST['user_price'] ?? 0);
    $apiPriceRaw = trim((string) ($_POST['api_price'] ?? ''));
    $apiPlanId   = Security::sanitizeString($_POST['api_plan_id'] ?? '');
    $isActive    = ($_POST['status'] ?? 'active') === 'active' ? 1 : 0;

    if ($name === '' || $examType === '' || $userPrice <= 0 || $apiPlanId === '') {
        $error = 'Please fill in all required fields.';
    } elseif ($providerId && ($providerError = validate_api_provider_for_service($pdo, $providerId, 'exam'))) {
        $error = $providerError;
    } else {
        $apiPrice  = $apiPriceRaw !== '' ? Security::sanitizeFloat($apiPriceRaw) : $userPrice;
        $serviceId = $examType;

        $pdo->prepare(
            'UPDATE exam_plans SET name = ?, exam_type = ?, service_id = ?, api_provider_id = ?,
             variation_code = ?, price = ?, api_price = ?, is_active = ? WHERE id = ?'
        )->execute([$name, $examType, $serviceId, $providerId, $apiPlanId, $userPrice, $apiPrice, $isActive, $id]);

        if (is_ajax()) {
            json_response(true, 'Exam PIN plan updated successfully.', 200);
        }
        flash('success', 'Exam PIN plan updated successfully.');
        redirect(url('admin/dashboard/exam-pins.php'));
    }

    if (is_ajax()) {
        json_response(false, $error ?: 'Update failed.', 422);
    }
}

$activeNav = 'exam-pins';
$pageTitle = 'Edit Exam PIN';

require dirname(__DIR__) . '/includes/header.php';
?>
<div class="mb-6">
    <a href="<?= url('admin/dashboard/exam-pins.php') ?>" class="text-sm text-indigo-600 hover:underline">← Back to Exam PINs</a>
</div>

<div class="glass-card p-5 md:p-6 max-w-xl">
    <h2 class="font-semibold text-lg mb-5">Edit Exam PIN Plan</h2>
    <?php if ($error && !is_ajax()): ?><p class="text-red-600 text-sm mb-4"><?= e($error) ?></p><?php endif; ?>

    <form data-ajax-form method="post" data-reload
          data-confirm-title="Save Exam Plan"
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
            <label class="text-sm text-slate-500 font-medium">Plan Name</label>
            <input name="name" required class="input-field mt-1" value="<?= e($plan['name']) ?>">
        </div>

        <div>
            <label class="text-sm text-slate-500 font-medium">Exam Type</label>
            <select name="exam_type" required class="input-field mt-1">
                <?php foreach (['waec' => 'WAEC', 'neco' => 'NECO', 'nabteb' => 'NABTEB'] as $value => $label): ?>
                    <option value="<?= e($value) ?>" <?= ($plan['exam_type'] === $value) ? 'selected' : '' ?>><?= e($label) ?></option>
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
            <label class="text-sm text-slate-500 font-medium">Status</label>
            <select name="status" class="input-field mt-1">
                <option value="active" <?= $plan['is_active'] ? 'selected' : '' ?>>Active</option>
                <option value="inactive" <?= !$plan['is_active'] ? 'selected' : '' ?>>Inactive</option>
            </select>
        </div>

        <div class="flex gap-3 pt-2">
            <button type="submit" class="btn-primary">Save Changes</button>
            <a href="<?= url('admin/dashboard/exam-pins.php') ?>" class="btn-secondary">Cancel</a>
        </div>
    </form>
</div>
<?php require dirname(__DIR__) . '/includes/footer.php';
