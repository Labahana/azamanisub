<?php
$pageTitle = 'User Details';
require_once '../includes/header.php';

if (!isset($_GET['id'])) {
    redirect('users.php');
}

$user_id = (int)$_GET['id'];
$admin = new Admin();
$user = $admin->getUserById($user_id);

if (!$user) {
    echo "User not found.";
    require_once '../includes/footer.php';
    exit;
}

// Fetch recent transactions for this user
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
// We can modify getAllTransactions to filter by user_id if needed, or query directly here.
// For now, let's query directly for simplicity or add method to Admin.
// Actually Admin::getAllTransactions supports filters but searching by phone might be messy.
// Let's add specific query here for now.
$pdo = Database::getInstance()->getConnection();
$stmt = $pdo->prepare("SELECT * FROM transactions WHERE user_id = ? ORDER BY created_at DESC LIMIT 20");
$stmt->execute([$user_id]);
$transactions = $stmt->fetchAll(PDO::FETCH_ASSOC);

?>

<div class="user-details-container">
    <div class="user-header card">
        <div class="user-avatar-placeholder">
            <?php echo strtoupper(substr($user['first_name'], 0, 1) . substr($user['last_name'], 0, 1)); ?>
        </div>
        <div class="user-info-main">
            <h2><?php echo e($user['first_name'] . ' ' . $user['last_name']); ?></h2>
            <p><?php echo e($user['email']); ?> | <?php echo e($user['phone']); ?></p>
            <div class="user-badges">
                <span class="status <?php echo e($user['status']); ?>"><?php echo ucfirst($user['status']); ?></span>
                <span class="role-badge"><?php echo ucfirst($user['role']); ?></span>
            </div>
        </div>
        <div class="user-balance-box">
            <small>Wallet Balance</small>
            <h3><?php echo format_price($user['balance']); ?></h3>
        </div>
    </div>

    <!-- Quick Actions -->
    <div class="action-buttons">
        <button class="btn btn-fund" onclick="openModal('fundModal')">Fund Wallet</button>
        <button class="btn btn-debit" onclick="openModal('debitModal')">Debit Wallet</button>
        <button class="btn btn-submit" onclick="openModal('loginDetailsModal')">Change Login Details</button>
        <?php if ($user['status'] == 'active'): ?>
            <button class="btn btn-suspend" onclick="updateStatus('suspended')">Suspend User</button>
        <?php else: ?>
            <button class="btn btn-activate" onclick="updateStatus('active')">Activate User</button>
        <?php endif; ?>
    </div>

    <!-- Transactions -->
    <div class="card mt-4">
        <h3>Recent Transactions</h3>
        <div class="table-responsive">
            <table class="table">
                <thead>
                    <tr>
                        <th>Date</th>
                        <th>Ref</th>
                        <th>Service</th>
                        <th>Type</th>
                        <th>Amount</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($transactions)): ?>
                        <tr><td colspan="6" class="text-center">No transactions found.</td></tr>
                    <?php else: ?>
                        <?php foreach ($transactions as $t): ?>
                            <tr>
                                <td><?php echo date('M d, H:i', strtotime($t['created_at'])); ?></td>
                                <td><?php echo e($t['reference']); ?></td>
                                <td><?php echo e($t['service']); ?></td>
                                <td><?php echo ucfirst($t['type']); ?></td>
                                <td><?php echo format_price($t['amount']); ?></td>
                                <td><span class="status <?php echo $t['status']; ?>"><?php echo ucfirst($t['status']); ?></span></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Fund Modal -->
<div id="fundModal" class="modal">
    <div class="modal-content">
        <span class="close" onclick="closeModal('fundModal')">&times;</span>
        <h3>Fund User Wallet</h3>
        <form id="fundForm">
            <input type="hidden" name="user_id" value="<?php echo $user_id; ?>">
            <input type="hidden" name="action" value="fund">
            <?php Security::getCsrfInput(); ?>
            <div class="form-group">
                <label>Amount</label>
                <input type="number" name="amount" class="form-control" required>
            </div>
            <div class="form-group">
                <label>Description/Reason</label>
                <input type="text" name="description" class="form-control" value="Admin Manual Funding">
            </div>
            <button type="submit" class="btn btn-submit">Fund Wallet</button>
        </form>
    </div>
</div>

<!-- Debit Modal -->
<div id="debitModal" class="modal">
    <div class="modal-content">
        <span class="close" onclick="closeModal('debitModal')">&times;</span>
        <h3>Debit User Wallet</h3>
        <form id="debitForm">
            <input type="hidden" name="user_id" value="<?php echo $user_id; ?>">
            <input type="hidden" name="action" value="debit">
            <?php Security::getCsrfInput(); ?>
            <div class="form-group">
                <label>Amount</label>
                <input type="number" name="amount" class="form-control" required>
            </div>
            <div class="form-group">
                <label>Description/Reason</label>
                <input type="text" name="description" class="form-control" value="Admin Correction/Debit">
            </div>
            <button type="submit" class="btn btn-debit">Debit Wallet</button>
        </form>
    </div>
</div>

<!-- Change Login Details Modal -->
<div id="loginDetailsModal" class="modal">
    <div class="modal-content">
        <span class="close" onclick="closeModal('loginDetailsModal')">&times;</span>
        <h3>Change User Login Details</h3>
        <p style="color: #888; font-size: 0.9em; margin-bottom: 15px;">Leave a field empty to keep it unchanged.</p>
        <form id="loginDetailsForm">
            <input type="hidden" name="user_id" value="<?php echo $user_id; ?>">
            <input type="hidden" name="action" value="change_login">
            <?php Security::getCsrfInput(); ?>
            <div class="form-group">
                <label>Phone Number</label>
                <input type="text" name="phone" class="form-control" value="<?php echo e($user['phone']); ?>" placeholder="e.g. 08012345678">
            </div>
            <div class="form-group">
                <label>New Password</label>
                <input type="password" name="new_password" class="form-control" placeholder="Enter new password (min 6 chars)">
            </div>
            <button type="submit" class="btn btn-submit">Update Login Details</button>
        </form>
    </div>
</div>


<script>
function openModal(id) { document.getElementById(id).style.display = 'block'; }
function closeModal(id) { document.getElementById(id).style.display = 'none'; }

async function updateStatus(status) {
    const confirmed = await adminModal.confirm({
        title: status === 'suspended' ? 'Suspend User' : 'Activate User',
        message: `Are you sure you want to ${status === 'suspended' ? 'suspend' : 'activate'} this user?`,
        type: status === 'suspended' ? 'warning' : 'info',
        confirmText: status === 'suspended' ? 'Yes, Suspend' : 'Yes, Activate'
    });
    
    if (!confirmed) return;
    
    adminModal.showProcessing('Updating user status...');
    
    try {
        const formData = new FormData();
        formData.append('action', 'status');
        formData.append('user_id', <?php echo $user_id; ?>);
        formData.append('status', status);
        formData.append('csrf_token', '<?php echo Security::generateCsrfToken(); ?>');
        
        const res = await fetch('<?php echo url("ajax/admin-user-action.php"); ?>', {
            method: 'POST',
            body: formData
        });
        const data = await res.json();
        
        if (data.success) {
            adminModal.success(data.message, { reload: true });
        } else {
            adminModal.error(data.message);
        }
    } catch (err) {
        adminModal.error('Request failed. Please try again.');
    }
}

document.getElementById('fundForm').addEventListener('submit', async function(e) {
    e.preventDefault();
    const amount = this.querySelector('input[name="amount"]').value;
    const description = this.querySelector('input[name="description"]').value;
    
    const confirmed = await adminModal.confirm({
        title: 'Fund User Wallet',
        message: `Add ₦${parseFloat(amount).toLocaleString()} to this user's wallet?`,
        type: 'money',
        confirmText: 'Yes, Fund'
    });
    
    if (!confirmed) return;
    
    closeModal('fundModal');
    adminModal.showProcessing('Funding wallet...');
    
    try {
        const res = await fetch('<?php echo url("ajax/admin-user-action.php"); ?>', {
            method: 'POST',
            body: new FormData(this)
        });
        const data = await res.json();
        
        if (data.success) {
            adminModal.success(data.message, { reload: true });
        } else {
            adminModal.error(data.message);
        }
    } catch (err) {
        adminModal.error('Request failed. Please try again.');
    }
});

document.getElementById('debitForm').addEventListener('submit', async function(e) {
    e.preventDefault();
    const amount = this.querySelector('input[name="amount"]').value;
    
    const confirmed = await adminModal.confirm({
        title: 'Debit User Wallet',
        message: `Remove ₦${parseFloat(amount).toLocaleString()} from this user's wallet?`,
        type: 'danger',
        confirmText: 'Yes, Debit'
    });
    
    if (!confirmed) return;
    
    closeModal('debitModal');
    adminModal.showProcessing('Processing debit...');
    
    try {
        const res = await fetch('<?php echo url("ajax/admin-user-action.php"); ?>', {
            method: 'POST',
            body: new FormData(this)
        });
        const data = await res.json();
        
        if (data.success) {
            adminModal.success(data.message, { reload: true });
        } else {
            adminModal.error(data.message);
        }
    } catch (err) {
        adminModal.error('Request failed. Please try again.');
    }
});

document.getElementById('loginDetailsForm').addEventListener('submit', async function(e) {
    e.preventDefault();
    const phone = this.querySelector('input[name="phone"]').value.trim();
    const newPassword = this.querySelector('input[name="new_password"]').value;
    
    if (!phone && !newPassword) {
        adminModal.error('Please provide a phone number or password to update.');
        return;
    }
    
    let changeList = [];
    if (phone) changeList.push('phone number');
    if (newPassword) changeList.push('password');
    
    const confirmed = await adminModal.confirm({
        title: 'Change Login Details',
        message: `Are you sure you want to change this user's ${changeList.join(' and ')}?`,
        type: 'warning',
        confirmText: 'Yes, Update'
    });
    
    if (!confirmed) return;
    
    closeModal('loginDetailsModal');
    adminModal.showProcessing('Updating login details...');
    
    try {
        const res = await fetch('<?php echo url("ajax/admin-user-action.php"); ?>', {
            method: 'POST',
            body: new FormData(this)
        });
        const data = await res.json();
        
        if (data.success) {
            adminModal.success(data.message, { reload: true });
        } else {
            adminModal.error(data.message);
        }
    } catch (err) {
        adminModal.error('Request failed. Please try again.');
    }
});

// Close modal when clicking outside
window.onclick = function(event) {
    if (event.target.classList.contains('modal')) {
        event.target.style.display = "none";
    }
}
</script>

<?php require_once '../includes/footer.php'; ?>
