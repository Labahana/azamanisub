<?php
$pageTitle = 'Manage Kirani Plans';
require_once '../includes/header.php';

$admin = new Admin();

// Fetch all Kirani plans
$plans = $admin->getAllKiraniPlans();

?>

<div class="page-header-flex">
    <h1>Kirani Plans</h1>
    <a href="kirani-plan-edit.php" class="btn-submit">Add New Plan</a>
</div>

<div class="card">
    <div class="table-responsive">
        <table class="table">
            <thead>
                <tr>
                    <th>Plan Name</th>
                    <th>API Provider</th>
                    <th>Data Amount</th>
                    <th>Validity</th>
                    <th>Price</th>
                    <th>API Price</th>
                    <th>API Plan ID</th>
                    <th>Status</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($plans)): ?>
                    <tr><td colspan="9" class="text-center">No Kirani plans found.</td></tr>
                <?php else: ?>
                    <?php foreach ($plans as $plan): ?>
                        <tr>
                            <td><?php echo e($plan['name']); ?></td>
                            <td><?php echo e($plan['provider_name'] ?? 'Default'); ?></td>
                            <td><?php echo e($plan['data_amount']); ?></td>
                            <td><?php echo e($plan['validity']); ?></td>
                            <td><?php echo e(format_price($plan['price'])); ?></td>
                            <td><?php echo e(format_price($plan['api_price'])); ?></td>
                            <td><code><?php echo e($plan['api_plan_id']); ?></code></td>
                            <td><span class="status <?php echo e($plan['status']); ?>"><?php echo e(ucfirst($plan['status'])); ?></span></td>
                            <td>
                                <a href="kirani-plan-edit.php?id=<?php echo e($plan['id']); ?>" class="btn-secondary">Edit</a>
                                <a href="#" class="btn-danger delete-plan-btn" data-id="<?php echo e($plan['id']); ?>" data-name="<?php echo e($plan['name']); ?>">Delete</a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<script>
document.querySelectorAll('.delete-plan-btn').forEach(btn => {
    btn.addEventListener('click', async function(e) {
        e.preventDefault();
        const id = this.dataset.id;
        const name = this.dataset.name;
        
        const confirmed = await adminModal.confirm({
            title: 'Delete Kirani Plan',
            message: `Are you sure you want to delete "${name}"? This action cannot be undone.`,
            type: 'danger',
            confirmText: 'Yes, Delete'
        });
        
        if (confirmed) {
            window.location.href = 'kirani-plan-delete.php?id=' + id;
        }
    });
});
</script>

<?php require_once '../includes/footer.php'; ?>
