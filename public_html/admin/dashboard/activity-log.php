<?php
$pageTitle = 'Admin Activity Log';
require_once '../includes/header.php';

$admin = new Admin();
$logs = $admin->getActivityLog();
?>

<h1>Admin Activity Log</h1>

<div class="card">
    <div class="table-responsive">
        <table class="table">
            <thead>
                <tr>
                    <th>Admin</th>
                    <th>Action</th>
                    <th>IP Address</th>
                    <th>Date</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($logs)): ?>
                    <tr><td colspan="4" class="text-center">No activity recorded yet.</td></tr>
                <?php else: ?>
                    <?php foreach ($logs as $log): ?>
                        <tr>
                            <td><?php echo e($log['first_name'] . ' ' . $log['last_name']); ?></td>
                            <td><?php echo e($log['action']); ?></td>
                            <td><?php echo e($log['ip_address']); ?></td>
                            <td><?php echo e(date('M d, Y h:i A', strtotime($log['created_at']))); ?></td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require_once '../includes/footer.php'; ?>
