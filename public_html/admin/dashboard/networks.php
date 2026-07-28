<?php
$pageTitle = 'Networks & Discounts';
require_once '../includes/header.php';

$admin = new Admin();
$networks = $admin->getNetworks();
?>

<h1>Manage Networks</h1>
<p>Set the discounts for airtime and data services for each network.</p>




<div class="network-settings-grid">
    <?php foreach ($networks as $network): ?>
    <div class="card network-card">
        <form class="networkSettingsForm" data-id="<?php echo e($network['id']); ?>">
            <div class="network-header">
                <img src="<?php echo e(url($network['image_url'])); ?>" alt="<?php echo e($network['name']); ?>">
                <h3><?php echo e($network['name']); ?></h3>
            </div>
            
            <input type="hidden" name="id" value="<?php echo e($network['id']); ?>">
            
            <div class="form-group">
                <label>Airtime Discount (%)</label>
                <input type="number" step="0.01" name="airtime_discount" class="form-control" value="<?php echo e($network['airtime_discount']); ?>">
            </div>
            <div class="form-group">
                <label>Data Discount (%)</label>
                <input type="number" step="0.01" name="data_discount" class="form-control" value="<?php echo e($network['data_discount']); ?>">
            </div>
            <div class="form-group">
                <label>Status</label>
                <select name="status" class="form-control">
                    <option value="active" <?php echo ($network['status'] == 'active' ? 'selected' : ''); ?>>Active</option>
                    <option value="inactive" <?php echo ($network['status'] == 'inactive' ? 'selected' : ''); ?>>Inactive</option>
                </select>
            </div>
            <div class="form-group">
                <button type="submit" class="btn-submit">Save Changes</button>
            </div>
        </form>
    </div>
    <?php endforeach; ?>
</div>

<?php require_once '../includes/footer.php'; ?>



<script>
document.querySelectorAll('.networkSettingsForm').forEach(form => {
    form.addEventListener('submit', async function(e) {
        e.preventDefault();
        
        const submitBtn = this.querySelector('.btn-submit');
        submitBtn.disabled = true;
        
        adminModal.showProcessing('Saving network settings...');
        
        const formData = new FormData(this);
        const csrfToken = "<?php echo Security::generateCsrfToken(); ?>";
        formData.append('csrf_token', csrfToken);
        
        try {
            const response = await fetch('<?php echo url("ajax/admin-update-network.php"); ?>', { method: 'POST', body: formData });
            const data = await response.json();
            
            if (data.success) {
                adminModal.success(data.message, { reload: true });
            } else {
                adminModal.error(data.message);
            }
        } catch (err) {
            adminModal.error('A network error occurred. Please try again.');
        } finally {
            submitBtn.disabled = false;
        }
    });
});
</script>
