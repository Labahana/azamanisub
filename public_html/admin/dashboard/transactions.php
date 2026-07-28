<?php
$pageTitle = 'All Transactions';
require_once '../includes/header.php';

$admin = new Admin();
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$limit = 25;
$filters = [
    'search' => $_GET['search'] ?? null
];

$result = $admin->getAllTransactions($page, $limit, $filters);
$transactions = $result['transactions'];
$totalPages = $result['total_pages'];
?>

<h1>All Transactions</h1>

<div class="card">
    <form method="GET" class="filter-form">
        <input type="text" name="search" placeholder="Search by Ref, Phone..." value="<?php echo e($filters['search']); ?>">
        <button type="submit">Filter</button>
    </form>

    <div class="table-responsive">
        <table class="table">
            <thead>
                <tr>
                    <th>User</th>
                    <th>Description</th>
                    <th>Reference</th>
                    <th>Amount</th>
                    <th>Status</th>
                    <th>Date</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($transactions)): ?>
                    <tr><td colspan="7" class="text-center">No transactions found.</td></tr>
                <?php else: ?>
                    <?php foreach ($transactions as $txn): ?>
                        <tr>
                            <td><?php echo e($txn['first_name'] . ' ' . $txn['last_name']); ?></td>
                            <td><?php echo e($txn['description']); ?></td>
                            <td><?php echo e($txn['reference']); ?></td>
                            <td><?php echo e(format_price($txn['amount'])); ?></td>
                            <td><span class="status <?php echo e($txn['status']); ?>"><?php echo e(ucfirst($txn['status'])); ?></span></td>
                            <td><?php echo e(date('M d, Y h:i A', strtotime($txn['created_at']))); ?></td>
                            <td><a href="#" class="btn-secondary">View</a></td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

    <!-- Pagination -->
    <div class="pagination">
        <?php for ($i = 1; $i <= $totalPages; $i++): ?>
            <a href="?page=<?php echo $i; ?>&search=<?php echo e($filters['search']); ?>" class="<?php echo $i == $page ? 'active' : ''; ?>"><?php echo $i; ?></a>
        <?php endfor; ?>
    </div>
</div>

<?php require_once '../includes/footer.php'; ?>

