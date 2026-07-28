<?php
$pageTitle = 'Manage Data Plans';
require_once '../includes/header.php';

$admin = new Admin();
$plans = $admin->getDataPlans();
?>

<div class="page-header-flex">
    <h1>Data Plans</h1>
    <a href="data-plan-edit.php" class="btn-submit">Add New Plan</a>
</div>

<div class="card">
    <div class="table-responsive">
        <table class="table">
            <thead>
                <tr>
                    <th>Network</th>
                    <th>Plan Name</th>
                    <th>Type</th>
                    <th>Price</th>
                    <th>Validity</th>
                    <th>Status</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($plans)): ?>
                    <tr><td colspan="7" class="text-center">No data plans found.</td></tr>
                <?php else: ?>
                    <?php foreach ($plans as $plan): ?>
                        <tr>
                            <td><?php echo e($plan['network_name']); ?></td>
                            <td><?php echo e($plan['name']); ?></td>
                            <td><?php echo e($plan['plan_type']); ?></td>
                            <td><?php echo e(format_price($plan['price'])); ?></td>
                            <td><?php echo e($plan['validity']); ?></td>
                            <td><span class="status <?php echo e($plan['status']); ?>"><?php echo e(ucfirst($plan['status'])); ?></span></td>
                            <td>
                                <a href="data-plan-edit.php?id=<?php echo e($plan['id']); ?>" class="btn-secondary">Edit</a>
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
            title: 'Delete Data Plan',
            message: `Are you sure you want to delete "${name}"? This action cannot be undone.`,
            type: 'danger',
            confirmText: 'Yes, Delete'
        });
        
        if (confirmed) {
            window.location.href = 'data-plan-delete.php?id=' + id;
        }
    });
});
</script>

<?php require_once '../includes/footer.php'; ?>
