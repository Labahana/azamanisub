<?php
$pageTitle = 'Manage Exam Providers';
require_once '../includes/header.php';

$admin = new Admin();
$providers = $admin->getExamProviders();
?>

<div class="page-header-flex">
    <h1>Exam Providers</h1>
    <a href="exam-provider-edit.php" class="btn-submit">Add New Provider</a>
</div>

<div class="card">
    <div class="table-responsive">
        <table class="table">
            <thead>
                <tr>
                    <th>Name</th>
                    <th>User Price</th>
                    <th>API Price</th>
                    <th>API Service ID</th>
                    <th>Status</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($providers)): ?>
                    <tr><td colspan="6" class="text-center">No exam providers found.</td></tr>
                <?php else: ?>
                    <?php foreach ($providers as $provider): ?>
                        <tr>
                            <td><strong><?php echo e($provider['name']); ?></strong></td>
                            <td><?php echo e(format_price($provider['price'])); ?></td>
                            <td><?php echo ($provider['api_price'] !== null) ? e(format_price($provider['api_price'])) : '<span style="color: var(--text-secondary);">Same as user</span>'; ?></td>
                            <td><?php echo e($provider['api_service_id'] ?? '—'); ?></td>
                            <td><span class="status <?php echo e($provider['status']); ?>"><?php echo e(ucfirst($provider['status'])); ?></span></td>
                            <td>
                                <a href="exam-provider-edit.php?id=<?php echo e($provider['id']); ?>" class="btn-secondary">Edit</a>
                                <a href="#" class="btn-danger delete-provider-btn" data-id="<?php echo e($provider['id']); ?>" data-name="<?php echo e($provider['name']); ?>">Delete</a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>




<script>
document.querySelectorAll('.delete-provider-btn').forEach(btn => {
    btn.addEventListener('click', async function(e) {
        e.preventDefault();
        const id = this.dataset.id;
        const name = this.dataset.name;
        
        const confirmed = await adminModal.confirm({
            title: 'Delete Exam Provider',
            message: `Are you sure you want to delete "${name}"? This action cannot be undone.`,
            type: 'danger',
            confirmText: 'Yes, Delete'
        });
        
        if (confirmed) {
            window.location.href = 'exam-provider-delete.php?id=' + id;
        }
    });
});
</script>

<?php require_once '../includes/footer.php'; ?>
