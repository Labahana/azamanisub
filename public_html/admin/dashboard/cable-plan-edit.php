<?php
$pageTitle = 'Edit Cable Plan';
require_once '../includes/header.php';

$admin = new Admin();
$plan = null;
$is_editing = false;

if (isset($_GET['id'])) {
    $is_editing = true;
    $plan_id = (int)$_GET['id'];
    $plan = $admin->getCablePlanById($plan_id);
    $pageTitle = 'Edit Cable Plan: ' . e($plan['name']);
} else {
    $pageTitle = 'Add New Cable Plan';
}

$providers = $admin->getCableProviders();

?>

<h1><?php echo $pageTitle; ?></h1>

<div class="card">


    <form id="cablePlanForm">
        <?php Security::getCsrfInput(); ?>
        <?php if ($is_editing): ?>
            <input type="hidden" name="id" value="<?php echo e($plan['id']); ?>">
        <?php endif; ?>

        <div class="form-group">
            <label>Cable Network (e.g. DStv, GOtv)</label>
            <select name="provider_id" class="form-control" required>
                <?php foreach($providers as $provider): ?>
                    <option value="<?php echo e($provider['id']); ?>" <?php echo ($is_editing && $plan['provider_id'] == $provider['id']) ? 'selected' : ''; ?>>
                        <?php echo e($provider['name']); ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <?php
        $providerModel = new ApiProvider();
        $providers = $providerModel->getProvidersByService('cable_tv');
        ?>
        <div class="form-group">
            <label>API Provider</label>
            <select name="api_provider_id" class="form-control">
                <option value="">-- Select Provider --</option>
                <?php foreach($providers as $prov): ?>
                    <option value="<?php echo $prov['id']; ?>" <?php echo (($plan['api_provider_id'] ?? '') == $prov['id']) ? 'selected' : ''; ?>>
                        <?php echo e($prov['name']); ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="form-group">
            <label>Plan Name</label>
            <input type="text" name="name" class="form-control" value="<?php echo e($plan['name'] ?? ''); ?>" required placeholder="e.g., DStv Padi">
        </div>
        
        <div class="form-group row">
            <div class="col-6">
                <label>User Price (₦)</label>
                <input type="number" step="0.01" name="price" class="form-control" value="<?php echo e($plan['price'] ?? ''); ?>" required>
            </div>
            <div class="col-6">
                <label>API Price (₦)</label>
                <input type="number" step="0.01" name="api_price" class="form-control" value="<?php echo e($plan['api_price'] ?? $plan['price'] ?? ''); ?>" placeholder="Leave empty to use User Price">
            </div>
        </div>
        
         <div class="form-group">
            <label>API Plan ID</label>
            <input type="text" name="api_plan_id" class="form-control" value="<?php echo e($plan['api_plan_id'] ?? ''); ?>" required placeholder="Provider plan ID (e.g. 123 or dstv-compact)">
        </div>

        <div class="form-group">
            <label>Status</label>
            <select name="status" class="form-control" required>
                <option value="active" <?php echo ($is_editing && $plan['status'] == 'active') ? 'selected' : ''; ?>>Active</option>
                <option value="inactive" <?php echo ($is_editing && $plan['status'] == 'inactive') ? 'selected' : ''; ?>>Inactive</option>
            </select>
        </div>

        <div class="form-group">
            <button type="submit" class="btn-submit">Save Plan</button>
            <a href="cable-plans.php" style="margin-left: 10px;">Cancel</a>
        </div>
    </form>
</div>

<?php require_once '../includes/footer.php'; ?>

<script>
document.getElementById('cablePlanForm').addEventListener('submit', async function(e) {
    e.preventDefault();
    const submitBtn = this.querySelector('.btn-submit');
    submitBtn.disabled = true;

    adminModal.showProcessing('Saving cable plan...');

    const formData = new FormData(this);
    formData.append('csrf_token', '<?php echo Security::generateCsrfToken(); ?>');

    try {
        const response = await fetch('<?php echo url("ajax/admin-save-cable-plan.php"); ?>', { method: 'POST', body: formData });
        const data = await response.json();

        if (data.success) {
            adminModal.success(data.message, {
                onClose: () => window.location.href = 'cable-plans.php'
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
