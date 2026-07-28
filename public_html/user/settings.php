<?php
$pageTitle = 'Settings';
require_once 'includes/header.php';

?>

<div class="page-header">
    <h1>Account Settings</h1>
    <p>Manage your security settings.</p>
</div>

<div class="form-container">
    <h3>Change Password</h3>
    <form id="passwordForm">
        <div class="form-group">
            <label for="current_password">Current Password</label>
            <input type="password" id="current_password" name="current_password" class="form-control" required>
        </div>
        <div class="form-group">
            <label for="new_password">New Password</label>
            <input type="password" id="new_password" name="new_password" class="form-control" required>
        </div>
        <div class="form-group">
            <label for="confirm_new_password">Confirm New Password</label>
            <input type="password" id="confirm_new_password" name="confirm_new_password" class="form-control" required>
        </div>
        <div class="form-group">
            <button type="submit" class="btn-submit">Change Password</button>
        </div>
    </form>
    
    <hr style="margin: 40px 0;">

    <h3>Change Transaction PIN</h3>
    <form id="pinForm">
        <div class="form-group">
            <label for="current_pin_password">Enter Your Password</label>
            <input type="password" id="current_pin_password" name="current_pin_password" class="form-control" required>
        </div>
        <div class="form-group">
            <label for="new_pin">New 4-Digit PIN</label>
            <input type="password" id="new_pin" name="new_pin" class="form-control" required maxlength="4">
        </div>
        <div class="form-group">
            <label for="confirm_new_pin">Confirm New PIN</label>
            <input type="password" id="confirm_new_pin" name="confirm_new_pin" class="form-control" required maxlength="4">
        </div>
        <div class="form-group">
            <button type="submit" class="btn-submit">Change PIN</button>
        </div>
    </form>

    <hr style="margin: 40px 0;">
    <h3 style="color:#b91c1c;">Delete Account</h3>
    <p>Permanently deactivate your account. Wallet must be empty first.</p>
    <p>
        <a href="<?php echo e(url('user/delete-account.php')); ?>" class="btn-submit" style="display:inline-block;background:#b91c1c;text-decoration:none;">
            Delete my account
        </a>
    </p>
    <p style="margin-top:16px;font-size:14px;">
        <a href="<?php echo e(url('privacy-policy.php')); ?>" target="_blank">Privacy Policy</a>
        ·
        <a href="<?php echo e(url('terms-of-service.php')); ?>" target="_blank">Terms of Service</a>
    </p>
</div>

<?php require_once 'includes/footer.php'; ?>

<script>
const csrfToken = '<?php echo Security::generateCsrfToken(); ?>';

// Password change
document.getElementById('passwordForm').addEventListener('submit', async function(e) {
    e.preventDefault();
    const btn = this.querySelector('button[type="submit"]');
    btn.disabled = true;
    btn.textContent = 'Changing...';
    
    const formData = new FormData(this);
    formData.append('csrf_token', csrfToken);
    formData.append('action', 'change_password');
    
    try {
        const response = await fetch('<?php echo url("ajax/update-security.php"); ?>', {
            method: 'POST',
            body: formData
        });
        const data = await response.json();
        alert(data.message);
        if (data.success) this.reset();
    } catch (e) {
        alert('An error occurred. Please try again.');
    }
    
    btn.disabled = false;
    btn.textContent = 'Change Password';
});

// PIN change
document.getElementById('pinForm').addEventListener('submit', async function(e) {
    e.preventDefault();
    const btn = this.querySelector('button[type="submit"]');
    btn.disabled = true;
    btn.textContent = 'Changing...';
    
    const formData = new FormData(this);
    formData.append('csrf_token', csrfToken);
    formData.append('action', 'change_pin');
    
    try {
        const response = await fetch('<?php echo url("ajax/update-security.php"); ?>', {
            method: 'POST',
            body: formData
        });
        const data = await response.json();
        alert(data.message);
        if (data.success) this.reset();
    } catch (e) {
        alert('An error occurred. Please try again.');
    }
    
    btn.disabled = false;
    btn.textContent = 'Change PIN';
});
</script>
