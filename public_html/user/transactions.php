<?php
$pageTitle = 'Transactions';
require_once 'includes/header.php';

$wallet = new Wallet();

// Pagination and filtering setup
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$limit = 15; // Transactions per page
$status_filter = isset($_GET['status']) ? htmlspecialchars($_GET['status']) : null;

$history = $wallet->getTransactionHistory($currentUser['id'], $page, $limit, $status_filter);
$transactions = $history['transactions'];
$totalPages = $history['total_pages'];

?>

<div class="page-header">
    <h1>Transaction History</h1>
    <p>View all your past transactions.</p>
</div>

<!-- Filter controls -->
<div class="filter-bar">
    <a href="?status=" class="<?php echo !$status_filter ? 'active' : ''; ?>">All</a>
    <a href="?status=successful" class="<?php echo $status_filter == 'successful' ? 'active' : ''; ?>">Successful</a>
    <a href="?status=pending" class="<?php echo $status_filter == 'pending' ? 'active' : ''; ?>">Pending</a>
    <a href="?status=failed" class="<?php echo $status_filter == 'failed' ? 'active' : ''; ?>">Failed</a>
</div>


<div class="transactions-list-full">
    <?php if (empty($transactions)): ?>
        <div class="card text-center">
            <p>No transactions found.</p>
        </div>
    <?php else: ?>
        <?php foreach ($transactions as $txn): ?>
            <a href="transaction-details.php?id=<?php echo e($txn['id']); ?>" class="transaction-item-link">
            <div class="transaction-item">
                <div class="transaction-icon <?php echo e($txn['type']); ?>"></div>
                <div class="transaction-details">
                    <p><?php echo e($txn['description']); ?></p>
                    <span><?php echo e(date('M d, Y - h:i A', strtotime($txn['created_at']))); ?></span>
                </div>
                <div class="transaction-info">
                    <p class="amount <?php echo in_array($txn['type'], ['wallet_funding', 'transfer_received', 'commission']) ? 'credit' : 'debit'; ?>">
                        <?php echo in_array($txn['type'], ['wallet_funding', 'transfer_received', 'commission']) ? '+' : '-'; ?>
                        <?php echo e(format_price($txn['amount'])); ?>
                    </p>
                    <span class="status <?php echo e($txn['status']); ?>"><?php echo e(ucfirst($txn['status'])); ?></span>
                </div>
            </div>
            </a>
        <?php endforeach; ?>
    <?php endif; ?>
</div>

<!-- Pagination -->
<div class="pagination">
    <?php if ($page > 1): ?>
        <a href="?page=<?php echo $page - 1; ?>&status=<?php echo $status_filter; ?>">&laquo; Previous</a>
    <?php endif; ?>

    <?php for ($i = 1; $i <= $totalPages; $i++): ?>
        <a href="?page=<?php echo $i; ?>&status=<?php echo $status_filter; ?>" class="<?php echo $i == $page ? 'active' : ''; ?>"><?php echo $i; ?></a>
    <?php endfor; ?>

    <?php if ($page < $totalPages): ?>
        <a href="?page=<?php echo $page + 1; ?>&status=<?php echo $status_filter; ?>">Next &raquo;</a>
    <?php endif; ?>
</div>


<?php require_once 'includes/footer.php'; ?>

<style>
.filter-bar {
    display: flex;
    gap: 10px;
    margin-bottom: 20px;
    background-color: var(--card-bg);
    padding: 10px;
    border-radius: 8px;
}
.filter-bar a {
    padding: 8px 15px;
    text-decoration: none;
    color: var(--text-color);
    border-radius: 6px;
    font-weight: 500;
}
.filter-bar a.active, .filter-bar a:hover {
    background-color: var(--primary-color);
    color: white;
}
.transactions-list-full {
    background-color: var(--card-bg);
    border-radius: 8px;
}
.text-center { text-align: center; padding: 30px; }

.pagination {
    display: flex;
    justify-content: center;
    margin-top: 30px;
    gap: 5px;
}
.pagination a {
    color: var(--primary-color);
    padding: 10px 15px;
    text-decoration: none;
    transition: background-color .3s;
    border: 1px solid var(--border-color);
    border-radius: 5px;
}
.pagination a.active {
    background-color: var(--primary-color);
    color: white;
    border-color: var(--primary-color);
}
.pagination a:hover:not(.active) {
    background-color: #f1f1f1;
}
.transaction-item-link {
    text-decoration: none;
    color: inherit;
}
</style>
