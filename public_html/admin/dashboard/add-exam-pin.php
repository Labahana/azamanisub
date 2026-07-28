<?php

declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/config/autoload.php';

Security::initSession();
Auth::requireAdmin();

$pdo = Database::getInstance();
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

        $stmt = $pdo->prepare(
            'INSERT INTO exam_plans
             (name, exam_type, service_id, api_provider_id, variation_code, price, api_price, is_active)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
        );
        $stmt->execute([
            $name,
            $examType,
            $serviceId,
            $providerId,
            $apiPlanId,
            $userPrice,
            $apiPrice,
            $isActive,
        ]);

        flash('success', 'Exam PIN plan added successfully.');
        redirect(url('admin/dashboard/exam-pins.php'));
    }
}

$activeNav = 'exam-pins';
$pageTitle = 'Add Exam PIN';

require dirname(__DIR__) . '/includes/header.php';
?>
<div class="mb-6">
    <a href="<?= url('admin/dashboard/exam-pins.php') ?>" class="text-sm text-indigo-600 hover:underline">← Back to Exam PINs</a>
</div>

<div class="glass-card p-5 md:p-6 max-w-xl">
    <h2 class="font-semibold text-lg mb-5">New Exam PIN Plan</h2>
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
            <label class="text-sm text-slate-500 font-medium">Plan Name</label>
            <input name="name" required class="input-field mt-1" placeholder="e.g. WAEC PIN"
                   value="<?= e($_POST['name'] ?? '') ?>">
        </div>

        <div>
            <label class="text-sm text-slate-500 font-medium">Exam Type</label>
            <select name="exam_type" required class="input-field mt-1">
                <option value="">-- Select Exam Type --</option>
                <?php foreach (['waec' => 'WAEC', 'neco' => 'NECO', 'nabteb' => 'NABTEB'] as $value => $label): ?>
                    <option value="<?= e($value) ?>" <?= (($_POST['exam_type'] ?? '') === $value) ? 'selected' : '' ?>>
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
                   placeholder="Provider plan ID (e.g. waec)"
                   value="<?= e($_POST['api_plan_id'] ?? '') ?>">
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
            <a href="<?= url('admin/dashboard/exam-pins.php') ?>" class="btn-secondary">Cancel</a>
        </div>
    </form>
</div>
<?php require dirname(__DIR__) . '/includes/footer.php';
