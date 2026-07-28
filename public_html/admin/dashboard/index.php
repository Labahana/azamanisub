<?php
$pageTitle = 'Admin Dashboard';
require_once '../includes/header.php';

// In a real app, you'd fetch these stats from the DB
$totalUsers = 0;
$totalTransactions = 0;
$totalWallets = 0;
$lowBalanceUsers = 0;

$pdo = Database::getInstance()->getConnection();
$pendingManualOrders = 0;
try {
    $totalUsers = $pdo->query("SELECT COUNT(id) FROM users")->fetchColumn();
    $totalTransactions = $pdo->query("SELECT COUNT(id) FROM transactions")->fetchColumn();
    $totalWallets = $pdo->query("SELECT SUM(balance) FROM users")->fetchColumn();
    $pendingManualOrders = (new Admin())->getPendingManualOrderCount();
} catch(PDOException $e) {
    //
}

?>

<div class="page-header">
    <h1>Dashboard Overview</h1>
    <p>Welcome back, Administrator</p>
</div>

<div class="cards-container">
    <div class="card stat-card">
        <div class="stat-card-top">
            <div>
                <h3>Total Users</h3>
                <p><?php echo number_format($totalUsers); ?></p>
            </div>
            <div class="stat-icon stat-icon-primary">
                <span>👥</span>
            </div>
        </div>
        <div class="stat-card-footer text-accent">
            <span class="fw-600">+0%</span> since last month
        </div>
    </div>

    <div class="card stat-card">
        <div class="stat-card-top">
            <div>
                <h3>Total Transactions</h3>
                <p><?php echo number_format($totalTransactions); ?></p>
            </div>
            <div class="stat-icon stat-icon-accent">
                <span>💸</span>
            </div>
        </div>
        <div class="stat-card-footer">
            All time records
        </div>
    </div>
    
    <div class="card stat-card">
        <div class="stat-card-top">
            <div>
                <h3>System Wallet Balance</h3>
                <p>₦<?php echo number_format($totalWallets, 2); ?></p>
            </div>
            <div class="stat-icon stat-icon-warning">
                <span>💰</span>
            </div>
        </div>
        <div class="stat-card-footer">
            Total user balances
        </div>
    </div>
</div>

<?php if ($pendingManualOrders > 0): ?>
<div class="card" style="margin-bottom: 1.5rem; border-left: 4px solid #f59e0b;">
    <h3 style="margin-top: 0;">Pending internet orders</h3>
    <p style="margin-bottom: 1rem;"><?php echo (int) $pendingManualOrders; ?> Smile / Alpha / Kirani order(s) need manual processing.</p>
    <a href="<?php echo e(url('admin/dashboard/manual-orders.php')); ?>" class="btn btn-primary">Process orders</a>
</div>
<?php endif; ?>

<div class="card">
    <div class="card-section-header">
        <h2>Recent Activity</h2>
        <a href="activity-log.php" class="btn btn-sm btn-primary">View All</a>
    </div>
    <div class="table-responsive">
        <table class="table">
            <thead>
                <tr>
                    <th>Date</th>
                    <th>User</th>
                    <th>Action</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody>
                <tr>
                    <td colspan="4" class="text-center text-secondary">No recent activity found.</td>
                </tr>
            </tbody>
        </table>
    </div>
</div>

<?php require_once '../includes/footer.php'; ?>
