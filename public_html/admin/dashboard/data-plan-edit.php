<?php
$pageTitle = 'Edit Data Plan';
require_once '../includes/header.php';

$admin = new Admin();
$plan = null;
$is_editing = false;

if (isset($_GET['id'])) {
    $is_editing = true;
    $plan_id = (int)$_GET['id'];
    $plan = $admin->getDataPlanById($plan_id);
    $pageTitle = 'Edit Data Plan: ' . e($plan['name']);
} else {
    $pageTitle = 'Add New Data Plan';
}

$networks = $admin->getNetworks();

$planTypes = $admin->getDataPlanTypes();

?>

<h1><?php echo $pageTitle; ?></h1>

<div class="card">


    <form id="dataPlanForm">
        <?php Security::getCsrfInput(); ?>
        <?php if ($is_editing): ?>
            <input type="hidden" name="id" value="<?php echo e($plan['id']); ?>">
        <?php endif; ?>

        <div class="form-group">
            <label>Network</label>
            <select name="network_id" id="network_select" class="form-control" required>
                <option value="">-- Select Network --</option>
                <?php foreach($networks as $network): ?>
                    <option value="<?php echo e($network['id']); ?>" <?php echo ($is_editing && $plan['network_id'] == $network['id']) ? 'selected' : ''; ?>>
                        <?php echo e($network['name']); ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        
        <?php
        $providerModel = new ApiProvider();
        $providers = $providerModel->getProvidersByService('data');
        ?>
        <div class="form-group">
            <label>API Provider</label>
            <select name="api_provider_id" class="form-control" required>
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
            <input type="text" name="name" class="form-control" value="<?php echo e($plan['name'] ?? ''); ?>" required placeholder="e.g., 1.5GB - 30 Days">
        </div>


        <div class="form-group">
            <label>Plan Type</label>
            <select name="plan_type_id" id="plan_type_select" class="form-control" required>
                <option value="">-- Select Plan Type --</option>
                <?php foreach ($planTypes as $pt): ?>
                    <option value="<?php echo $pt['id']; ?>" 
                            data-network="<?php echo $pt['network_id']; ?>"
                            <?php echo ($is_editing && ($plan['plan_type_id'] ?? 0) == $pt['id']) ? 'selected' : ''; ?>>
                        <?php echo e($pt['name']); ?>
                    </option>
                <?php endforeach; ?>
            </select>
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
            <input type="text" name="api_plan_id" class="form-control" value="<?php echo e($plan['api_plan_id'] ?? ''); ?>" required placeholder="The ID from the API provider">
        </div>
        
        <div class="form-group">
            <label>Validity</label>
            <input type="text" name="validity" class="form-control" value="<?php echo e($plan['validity'] ?? ''); ?>" required placeholder="e.g., 30 Days">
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
            <a href="data-plans.php" style="margin-left: 10px;">Cancel</a>
        </div>
    </form>
</div>

<?php require_once '../includes/footer.php'; ?>

<script>
document.getElementById('dataPlanForm').addEventListener('submit', async function(e) {
    e.preventDefault();
    const submitBtn = this.querySelector('.btn-submit');
    submitBtn.disabled = true;

    adminModal.showProcessing('Saving data plan...');

    const formData = new FormData(this);
    formData.append('csrf_token', '<?php echo Security::generateCsrfToken(); ?>');

    try {
        const response = await fetch('<?php echo url("ajax/admin-save-data-plan.php"); ?>', { method: 'POST', body: formData });
        const data = await response.json();

        if (data.success) {
            adminModal.success(data.message, {
                onClose: () => window.location.href = 'data-plans.php'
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

<script>
document.addEventListener('DOMContentLoaded', function() {
    const networkSelect = document.getElementById('network_select');
    const planTypeSelect = document.getElementById('plan_type_select');
    const planTypeOptions = Array.from(planTypeSelect.options);

    function filterPlanTypes() {
        const selectedNetworkId = networkSelect.value;
        
        // Reset selection if the currently selected option is hidden
        const currentSelected = planTypeSelect.options[planTypeSelect.selectedIndex];
        let currentSelectedHidden = false;

        planTypeSelect.innerHTML = '';
        // Always add the default option
        planTypeSelect.appendChild(planTypeOptions[0]);

        let hasAvailableOptions = false;

        for (let i = 1; i < planTypeOptions.length; i++) {
            const option = planTypeOptions[i];
            const networkId = option.getAttribute('data-network');
            
            if (networkId === selectedNetworkId || !networkId) { // !networkId just in case
                planTypeSelect.appendChild(option);
                hasAvailableOptions = true;
            }
        }
        
        // If we preserved the selected option, make sure it's selected again
        if (currentSelected && currentSelected.value && currentSelected.parentElement) {
            planTypeSelect.value = currentSelected.value;
        } else {
             planTypeSelect.value = "";
        }
    }

    networkSelect.addEventListener('change', filterPlanTypes);
    
    // Run on load if network is already selected
    if (networkSelect.value) {
        // filterPlanTypes(); 
        // Note: Running on load might deselect the current value effectively because we rebuild the innerHTML.
        // Better logic: Just hide/show with CSS or property, but Safari/some browsers verify select options strict.
        // Re-appending is safest but resets selection if not careful.
        // I will stick to the simplified logic above but ensure I re-select the correct value.
        // Actually for edit mode, PHP renders 'selected' attribute.
        // If I rebuild innerHTML, those attributes might be lost if I use the initial `planTypeOptions` array which refers to DOM elements.
        // Wait, `planTypeOptions` holds references to the DOM elements. If I append them back, their attributes including 'selected' should persist?
        // Let's verify. Yes, DOM elements retain state.
        
        filterPlanTypes();
    }
});
</script>
