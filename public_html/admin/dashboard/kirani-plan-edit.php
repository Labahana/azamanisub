<?php
$pageTitle = isset($_GET['id']) ? 'Edit Kirani Plan' : 'Add Kirani Plan';
require_once '../includes/header.php';

$admin = new Admin();
$plan = null;
$is_editing = false;

if (isset($_GET['id'])) {
    $is_editing = true;
    $plan_id = (int)$_GET['id'];
    $plan = $admin->getKiraniPlanById($plan_id);
    if (!$plan) {
        die("Plan not found.");
    }
}

$providerModel = new ApiProvider();
$providers = $providerModel->getProvidersByService('kirani');
?>

<div class="page-header-flex">
    <h1><?php echo $is_editing ? 'Edit' : 'Add'; ?> Kirani Plan</h1>
    <a href="kirani-plans.php" class="btn-secondary">Back to Plans</a>
</div>

<div class="card" style="max-width: 600px;">
    <form id="kiraniPlanForm">
        <?php Security::getCsrfInput(); ?>
        <?php if ($is_editing): ?>
            <input type="hidden" name="id" value="<?php echo e($plan['id']); ?>">
        <?php endif; ?>

        <div class="form-group">
            <label>API Provider</label>
            <select name="api_provider_id" class="form-control" required>
                <option value="">-- Select Provider --</option>
                <?php foreach($providers as $prov): ?>
                    <option value="<?php echo e($prov['id']); ?>" <?php echo (($plan['api_provider_id'] ?? '') == $prov['id']) ? 'selected' : ''; ?>>
                        <?php echo e($prov['name']); ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="form-group">
            <label>Plan Name</label>
            <input type="text" name="name" class="form-control" value="<?php echo e($plan['name'] ?? ''); ?>" required placeholder="e.g. Kirani 1GB">
        </div>

        <div class="form-group">
            <label>Data Amount</label>
            <input type="text" name="data_amount" class="form-control" value="<?php echo e($plan['data_amount'] ?? ''); ?>" required placeholder="e.g. 1GB, 2GB, Unlimited">
        </div>

        <div class="form-group">
            <label>Validity</label>
            <input type="text" name="validity" class="form-control" value="<?php echo e($plan['validity'] ?? ''); ?>" required placeholder="e.g. 30 Days">
        </div>

        <div class="form-row" style="display: grid; grid-template-columns: 1fr 1fr; gap: 15px;">
            <div class="form-group">
                <label>Price (₦)</label>
                <input type="number" name="price" class="form-control" value="<?php echo e($plan['price'] ?? ''); ?>" required step="0.01" min="0">
            </div>

            <div class="form-group">
                <label>API Price (₦)</label>
                <input type="number" name="api_price" class="form-control" value="<?php echo e($plan['api_price'] ?? ''); ?>" step="0.01" min="0" placeholder="Leave empty to use Price">
                <small style="color: #666;">Reseller/API cost</small>
            </div>
        </div>

        <div class="form-group">
            <label>Provider Amount Code</label>
            <input type="text" name="api_plan_id" class="form-control" value="<?php echo e($plan['api_plan_id'] ?? ''); ?>" required placeholder="e.g. 100, 1000">
            <small style="color: #666;">Sent as <code>amount</code> to Kirani API (provider recharge amount)</small>
        </div>

        <div class="form-group">
            <label>Status</label>
            <select name="status" class="form-control" required>
                <option value="active" <?php echo ($plan['status'] ?? '') === 'active' ? 'selected' : ''; ?>>Active</option>
                <option value="inactive" <?php echo ($plan['status'] ?? '') === 'inactive' ? 'selected' : ''; ?>>Inactive</option>
            </select>
        </div>

        <div class="form-group" style="margin-top: 20px;">
            <button type="submit" class="btn-submit"><?php echo $is_editing ? 'Update' : 'Add'; ?> Plan</button>
            <a href="kirani-plans.php" style="margin-left: 10px;">Cancel</a>
        </div>
    </form>
</div>

<?php require_once '../includes/footer.php'; ?>

<script>
document.getElementById('kiraniPlanForm').addEventListener('submit', async function(e) {
    e.preventDefault();
    const submitBtn = this.querySelector('.btn-submit');
    submitBtn.disabled = true;

    adminModal.showProcessing('Saving Kirani plan...');

    const formData = new FormData(this);
    formData.append('csrf_token', '<?php echo Security::generateCsrfToken(); ?>');

    try {
        const response = await fetch('<?php echo url("ajax/admin-save-kirani-plan.php"); ?>', { method: 'POST', body: formData });
        const data = await response.json();

        if (data.success) {
            adminModal.success(data.message, {
                onClose: () => window.location.href = 'kirani-plans.php'
            });
        } else {
            adminModal.error(data.message);
        }
    } catch (err) {
        adminModal.error('A network error occurred. Please try again.');
    } finally {
        submitBtn.disabled = false;
    }
});
</script>
