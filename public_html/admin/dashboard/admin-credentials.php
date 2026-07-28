<?php
$pageTitle = 'Admin Credentials';
require_once '../includes/header.php';

// Refresh admin data
$adminUser = (new Auth())->admin();
if (!$adminUser) {
    redirect('admin/login.php');
}
?>

<!-- Profile Overview -->
<div class="cred-profile-card">
    <div class="cred-avatar">
        <?php echo strtoupper(substr($adminUser['name'], 0, 1)); ?>
    </div>
    <div class="cred-profile-info">
        <h2><?php echo e($adminUser['name']); ?></h2>
        <p><?php echo e($adminUser['email']); ?></p>
        <span class="cred-role-badge">Administrator</span>
    </div>
</div>

<!-- Tabbed Settings -->
<div class="cred-tabs">
    <button class="cred-tab active" data-tab="profile">
        <span>👤</span> Profile
    </button>
    <button class="cred-tab" data-tab="email">
        <span>📧</span> Email
    </button>
    <button class="cred-tab" data-tab="password">
        <span>🔐</span> Password
    </button>
</div>

<div class="cred-tab-content">
    <!-- Profile Tab -->
    <div class="cred-pane active" id="tab-profile">
        <div class="cred-section-card">
            <div class="cred-section-header">
                <div class="cred-section-icon">👤</div>
                <div>
                    <h3>Display Name</h3>
                    <p>This name appears across the admin panel</p>
                </div>
            </div>
            <form id="nameForm" class="cred-form">
                <input type="hidden" name="action" value="change_name">
                <div class="cred-current-value">
                    <label>Current Name</label>
                    <span><?php echo e($adminUser['name']); ?></span>
                </div>
                <div class="cred-form-group">
                    <label for="new_name">New Display Name</label>
                    <input type="text" id="new_name" name="new_name" class="cred-input" placeholder="Enter new name" required>
                </div>
                <button type="submit" class="cred-btn cred-btn-primary">
                    <span>💾</span> Update Name
                </button>
            </form>
        </div>
    </div>

    <!-- Email Tab -->
    <div class="cred-pane" id="tab-email">
        <div class="cred-section-card">
            <div class="cred-section-header">
                <div class="cred-section-icon">📧</div>
                <div>
                    <h3>Login Email</h3>
                    <p>Used for admin login and recovery</p>
                </div>
            </div>
            <form id="emailForm" class="cred-form">
                <input type="hidden" name="action" value="change_email">
                <div class="cred-current-value">
                    <label>Current Email</label>
                    <span><?php echo e($adminUser['email']); ?></span>
                </div>
                <div class="cred-form-group">
                    <label for="new_email">New Email Address</label>
                    <input type="email" id="new_email" name="new_email" class="cred-input" placeholder="admin@example.com" required>
                </div>
                <div class="cred-form-group">
                    <label for="verify_password">Confirm Password</label>
                    <div class="cred-input-wrapper">
                        <input type="password" id="verify_password" name="verify_password" class="cred-input" placeholder="Enter your current password" required>
                        <button type="button" class="cred-toggle-pw" onclick="togglePw('verify_password', this)">👁️</button>
                    </div>
                    <small class="cred-hint">Required for security verification</small>
                </div>
                <button type="submit" class="cred-btn cred-btn-primary">
                    <span>📧</span> Update Email
                </button>
            </form>
        </div>
    </div>

    <!-- Password Tab -->
    <div class="cred-pane" id="tab-password">
        <div class="cred-section-card">
            <div class="cred-section-header">
                <div class="cred-section-icon">🔐</div>
                <div>
                    <h3>Change Password</h3>
                    <p>Use a strong, unique password to secure your account</p>
                </div>
            </div>
            <form id="passwordForm" class="cred-form">
                <input type="hidden" name="action" value="change_password">
                <div class="cred-form-group">
                    <label for="current_password">Current Password</label>
                    <div class="cred-input-wrapper">
                        <input type="password" id="current_password" name="current_password" class="cred-input" required>
                        <button type="button" class="cred-toggle-pw" onclick="togglePw('current_password', this)">👁️</button>
                    </div>
                </div>
                <div class="cred-form-group">
                    <label for="new_password">New Password</label>
                    <div class="cred-input-wrapper">
                        <input type="password" id="new_password" name="new_password" class="cred-input" minlength="8" required oninput="checkStrength(this.value)">
                        <button type="button" class="cred-toggle-pw" onclick="togglePw('new_password', this)">👁️</button>
                    </div>
                    <div class="cred-pw-strength">
                        <div class="cred-pw-bar" id="pw-bar"></div>
                    </div>
                    <small class="cred-hint" id="pw-hint">Minimum 8 characters</small>
                </div>
                <div class="cred-form-group">
                    <label for="confirm_password">Confirm New Password</label>
                    <div class="cred-input-wrapper">
                        <input type="password" id="confirm_password" name="confirm_password" class="cred-input" minlength="8" required>
                        <button type="button" class="cred-toggle-pw" onclick="togglePw('confirm_password', this)">👁️</button>
                    </div>
                </div>
                <button type="submit" class="cred-btn cred-btn-danger">
                    <span>🔒</span> Change Password
                </button>
            </form>
        </div>
    </div>
</div>

<?php require_once '../includes/footer.php'; ?>




<script>
// Tab switching
document.querySelectorAll('.cred-tab').forEach(tab => {
    tab.addEventListener('click', function() {
        document.querySelectorAll('.cred-tab').forEach(t => t.classList.remove('active'));
        document.querySelectorAll('.cred-pane').forEach(p => p.classList.remove('active'));
        this.classList.add('active');
        document.getElementById('tab-' + this.dataset.tab).classList.add('active');
    });
});

// Toggle password visibility
function togglePw(id, btn) {
    const input = document.getElementById(id);
    if (input.type === 'password') {
        input.type = 'text';
        btn.textContent = '🙈';
    } else {
        input.type = 'password';
        btn.textContent = '👁️';
    }
}

// Password strength checker
function checkStrength(pw) {
    const bar = document.getElementById('pw-bar');
    const hint = document.getElementById('pw-hint');
    let strength = 0;
    if (pw.length >= 8) strength++;
    if (pw.length >= 12) strength++;
    if (/[A-Z]/.test(pw)) strength++;
    if (/[0-9]/.test(pw)) strength++;
    if (/[^A-Za-z0-9]/.test(pw)) strength++;

    const levels = [
        { width: '0%', color: '#e2e8f0', text: 'Minimum 8 characters' },
        { width: '20%', color: '#ef4444', text: 'Weak' },
        { width: '40%', color: '#f97316', text: 'Fair' },
        { width: '60%', color: '#eab308', text: 'Good' },
        { width: '80%', color: '#22c55e', text: 'Strong' },
        { width: '100%', color: '#10b981', text: 'Excellent' }
    ];
    const level = levels[strength];
    bar.style.width = level.width;
    bar.style.background = level.color;
    hint.textContent = level.text;
    hint.style.color = level.color;
}

// AJAX form submission for all credentials forms
const ajaxUrl = '<?php echo url("ajax/admin-update-credentials.php"); ?>';
const csrfToken = '<?php echo Security::generateCsrfToken(); ?>';

function submitCredForm(form) {
    form.addEventListener('submit', async function(e) {
        e.preventDefault();
        const submitBtn = this.querySelector('.cred-btn');
        const originalText = submitBtn.innerHTML;
        
        submitBtn.disabled = true;
        submitBtn.innerHTML = '<span>⏳</span> Processing...';
        
        const formData = new FormData(this);
        formData.append('csrf_token', csrfToken);
        
        try {
            const res = await fetch(ajaxUrl, { method: 'POST', body: formData });
            const data = await res.json();
            
            if (data.success) {
                adminModal.success(data.message, { 
                    reload: true,
                    title: 'Updated!' 
                });
            } else {
                adminModal.error(data.message);
            }
            
            if (data.csrf_token) {
                // Refresh token for next request
            }
        } catch (err) {
            adminModal.error('An unexpected error occurred. Please try again.');
            console.error(err);
        } finally {
            submitBtn.disabled = false;
            submitBtn.innerHTML = originalText;
        }
    });
}

submitCredForm(document.getElementById('nameForm'));
submitCredForm(document.getElementById('emailForm'));
submitCredForm(document.getElementById('passwordForm'));
</script>
