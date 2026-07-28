<?php
$pageTitle = 'Manage Users';
require_once '../includes/header.php';

$admin = new Admin();
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$search = trim($_GET['search'] ?? '');
$limit = 20;

$result = $admin->getAllUsers($page, $limit, $search);
$users = $result['users'];
$totalPages = $result['total_pages'];
?>

<h1>Users</h1>

<!-- Search Bar -->
<div class="card" style="margin-bottom: 20px; padding: 15px;">
    <form method="GET" action="" style="display: flex; gap: 10px; align-items: center; flex-wrap: wrap;">
        <input type="text" name="search" class="form-control" value="<?php echo e($search); ?>" placeholder="Search by name, phone, or email..." style="flex: 1; min-width: 200px;">
        <button type="submit" class="btn btn-submit">Search</button>
        <?php if ($search !== ''): ?>
            <a href="users.php" class="btn btn-debit" style="text-decoration: none;">Clear</a>
        <?php endif; ?>
    </form>
    <?php if ($search !== ''): ?>
        <small style="color: #888; margin-top: 8px; display: block;">Showing <?php echo $result['total_records']; ?> result(s) for "<?php echo e($search); ?>"</small>
    <?php endif; ?>
</div>

<div class="card">
    <div class="table-responsive">
        <table class="table">
            <thead>
                <tr>
                    <th>S/N</th>
                    <th>Name</th>
                    <th>Phone</th>
                    <th>Email</th>
                    <th>Balance</th>
                    <th>Status</th>
                    <th>Joined</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($users)): ?>
                    <tr><td colspan="8" style="text-align: center;">No users found.</td></tr>
                <?php else: ?>
                    <?php foreach ($users as $index => $user): ?>
                        <tr>
                            <td><?php echo (($page - 1) * $limit) + $index + 1; ?></td>
                            <td><?php echo e($user['first_name'] . ' ' . $user['last_name']); ?></td>
                            <td><?php echo e($user['phone']); ?></td>
                            <td><?php echo e($user['email']); ?></td>
                            <td><?php echo e(format_price($user['balance'])); ?></td>
                            <td><span class="status <?php echo e($user['status']); ?>"><?php echo e(ucfirst($user['status'])); ?></span></td>
                            <td><?php echo e(date('M d, Y', strtotime($user['created_at']))); ?></td>
                            <td><a href="user-details.php?id=<?php echo $user['id']; ?>" class="btn btn-sm btn-primary">View</a></td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Pagination -->
<div class="pagination" style="justify-content: start; margin-top: 20px;">
    <?php
    $queryParams = $search !== '' ? '&search=' . urlencode($search) : '';
    for ($i = 1; $i <= $totalPages; $i++): ?>
        <a href="?page=<?php echo $i . $queryParams; ?>" class="<?php echo $i == $page ? 'active' : ''; ?>"><?php echo $i; ?></a>
    <?php endfor; ?>
</div>

<?php require_once '../includes/footer.php'; ?>
