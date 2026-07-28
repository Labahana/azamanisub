<?php
$pageTitle = 'Edit Exam Provider';
require_once '../includes/header.php';

$admin = new Admin();
$provider = null;
$is_editing = false;

if (isset($_GET['id'])) {
    $is_editing = true;
    $provider_id = (int)$_GET['id'];
    $provider = $admin->getExamProviderById($provider_id);
    if (!$provider) {
        redirect('admin/dashboard/exam-providers.php');
    }
    $pageTitle = 'Edit Exam Provider: ' . e($provider['name']);
} else {
    $pageTitle = 'Add New Exam Provider';
}

?>

<h1><?php echo $pageTitle; ?></h1>

<div class="card">


    <form id="examProviderForm">
        <?php Security::getCsrfInput(); ?>
        <?php if ($is_editing): ?>
            <input type="hidden" name="id" value="<?php echo e($provider['id']); ?>">
        <?php endif; ?>

        <div class="form-group">
            <label>Provider Name</label>
            <input type="text" name="name" class="form-control" value="<?php echo e($provider['name'] ?? ''); ?>" required placeholder="e.g., WAEC, NECO, NABTEB">
        </div>
        
        <div class="form-group row">
            <div class="col-6">
                <label>User Price (₦)</label>
                <input type="number" step="0.01" name="price" class="form-control" value="<?php echo e($provider['price'] ?? ''); ?>" required>
            </div>
            <div class="col-6">
                <label>API Price (₦)</label>
                <input type="number" step="0.01" name="api_price" class="form-control" value="<?php echo e($provider['api_price'] ?? ''); ?>" placeholder="Leave empty to use User Price">
            </div>
        </div>
        
        <div class="form-group">
            <label>API Service ID</label>
            <input type="text" name="api_service_id" class="form-control" value="<?php echo e($provider['api_service_id'] ?? ''); ?>" placeholder="Optional: Provider's API ID for this exam type">
        </div>

        <div class="form-group">
            <label>Status</label>
            <select name="status" class="form-control" required>
                <option value="active" <?php echo ($is_editing && $provider['status'] == 'active') ? 'selected' : ''; ?>>Active</option>
                <option value="inactive" <?php echo ($is_editing && $provider['status'] == 'inactive') ? 'selected' : ''; ?>>Inactive</option>
            </select>
        </div>

        <div class="form-group">
            <button type="submit" class="btn-submit">Save Provider</button>
            <a href="exam-providers.php" style="margin-left: 10px;">Cancel</a>
        </div>
    </form>
</div>


<?php require_once '../includes/footer.php'; ?>

<script>
document.getElementById('examProviderForm').addEventListener('submit', async function(e) {
    e.preventDefault();
    const submitBtn = this.querySelector('.btn-submit');
    submitBtn.disabled = true;

    adminModal.showProcessing('Saving exam provider...');

    const formData = new FormData(this);
    formData.append('csrf_token', '<?php echo Security::generateCsrfToken(); ?>');

    try {
        const response = await fetch('<?php echo url("ajax/admin-save-exam-provider.php"); ?>', { method: 'POST', body: formData });
        const data = await response.json();

        if (data.success) {
            adminModal.success(data.message, {
                onClose: () => window.location.href = 'exam-providers.php'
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
