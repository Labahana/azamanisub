<?php
$pageTitle = 'My Profile';
require_once 'includes/header.php';

// Get referral stats
$referral = new Referral();
$refStats = $referral->getUserStats($currentUser['id']);
$referralLink = url('auth/register.php?ref=' . urlencode($currentUser['referral_code']));
?>

<div class="page-header">
    <h1>My Profile</h1>
    <p>View and manage your account details.</p>
</div>

<!-- Referral Stats Card -->
<div class="referral-stats-card">
    <div class="referral-card-header">
        <span class="referral-icon">&#127942;</span>
        <div>
            <h3>Referral Program</h3>
            <p>Invite friends and earn rewards</p>
        </div>
    </div>
    
    <div class="referral-stats-grid">
        <div class="referral-stat">
            <span class="stat-value"><?php echo number_format($refStats['total_referrals']); ?></span>
            <span class="stat-label">Total Referrals</span>
        </div>
        <div class="referral-stat">
            <span class="stat-value"><?php echo format_price($refStats['total_earnings']); ?></span>
            <span class="stat-label">Total Earnings</span>
        </div>
        <div class="referral-stat">
            <span class="stat-value"><?php echo format_price($refStats['this_month_earnings']); ?></span>
            <span class="stat-label">This Month</span>
        </div>
    </div>
    
    <div class="referral-code-section">
        <div class="code-box">
            <span class="code-label">Your Referral Code:</span>
            <div class="code-display">
                <span id="profileReferralCode"><?php echo e($currentUser['referral_code']); ?></span>
                <button onclick="copyReferralCode()" class="btn-copy-sm">Copy</button>
            </div>
        </div>
        <a href="referrals.php" class="btn-view-referrals">View Referral Dashboard &rarr;</a>
    </div>
</div>

<div class="form-container">
    <h3 class="section-title">Account Information</h3>
    <form id="profileForm">
        <div class="form-group">
            <label>First Name</label>
            <input type="text" class="form-control" value="<?php echo e($currentUser['first_name']); ?>" disabled>
        </div>
        <div class="form-group">
            <label>Last Name</label>
            <input type="text" class="form-control" value="<?php echo e($currentUser['last_name']); ?>" disabled>
        </div>
        <div class="form-group">
            <label>Phone Number</label>
            <input type="text" class="form-control" value="<?php echo e($currentUser['phone']); ?>" disabled>
        </div>
        <div class="form-group">
            <label>Email Address</label>
            <input type="text" class="form-control" value="<?php echo e($currentUser['email'] ?? 'Not set'); ?>" disabled>
        </div>
        <hr>
        <div class="form-group">
            <label>Identity (BVN / NIN)</label>
            <div class="form-control" style="background:#f8f9fa;display:flex;justify-content:space-between;align-items:center;gap:12px;">
                <span>
                    <?php if (!empty($currentUser['has_kyc'])): ?>
                        <?php echo e(strtoupper((string) ($currentUser['kyc_id_type'] ?? 'ID'))); ?> verified
                        <?php if (!empty($currentUser['has_virtual_account'])): ?> · Funding account active<?php endif; ?>
                    <?php else: ?>
                        Not verified yet
                    <?php endif; ?>
                </span>
                <a href="<?php echo e(url('user/profile-identity.php')); ?>" style="font-weight:600;white-space:nowrap;">Manage</a>
            </div>
        </div>
        <p class="text-center">To change your password or transaction PIN, please visit the settings page.</p>
        <div class="form-group text-center">
            <a href="settings.php" class="btn-submit" style="display: inline-block; width: auto; text-decoration: none; padding: 14px 30px;">Go to Settings</a>
        </div>
    </form>
</div>

<style>
.referral-stats-card {
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    border-radius: 12px;
    padding: 25px;
    margin-bottom: 30px;
    color: white;
}

.referral-card-header {
    display: flex;
    align-items: center;
    gap: 15px;
    margin-bottom: 20px;
}

.referral-icon {
    font-size: 2.5em;
}

.referral-card-header h3 {
    margin: 0;
    font-size: 1.3em;
}

.referral-card-header p {
    margin: 5px 0 0 0;
    opacity: 0.9;
}

.referral-stats-grid {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 20px;
    margin-bottom: 25px;
    padding: 20px;
    background: rgba(255,255,255,0.1);
    border-radius: 10px;
}

.referral-stat {
    text-align: center;
}

.stat-value {
    display: block;
    font-size: 1.5em;
    font-weight: bold;
    margin-bottom: 5px;
}

.stat-label {
    font-size: 0.85em;
    opacity: 0.9;
}

.referral-code-section {
    display: flex;
    justify-content: space-between;
    align-items: center;
    flex-wrap: wrap;
    gap: 15px;
}

.code-box {
    display: flex;
    flex-direction: column;
    gap: 8px;
}

.code-label {
    font-size: 0.85em;
    opacity: 0.9;
}

.code-display {
    display: flex;
    align-items: center;
    gap: 10px;
}

.code-display span {
    background: rgba(255,255,255,0.2);
    padding: 8px 20px;
    border-radius: 6px;
    font-family: monospace;
    font-size: 1.2em;
    letter-spacing: 2px;
}

.btn-copy-sm {
    background: white;
    color: #667eea;
    border: none;
    padding: 8px 15px;
    border-radius: 6px;
    cursor: pointer;
    font-weight: 500;
    transition: all 0.3s;
}

.btn-copy-sm:hover {
    background: #f8f9fa;
}

.btn-view-referrals {
    background: rgba(255,255,255,0.2);
    color: white;
    padding: 12px 20px;
    border-radius: 6px;
    text-decoration: none;
    font-weight: 500;
    transition: all 0.3s;
}

.btn-view-referrals:hover {
    background: rgba(255,255,255,0.3);
}

.section-title {
    margin-bottom: 20px;
    color: #333;
}

@media (max-width: 576px) {
    .referral-stats-grid {
        grid-template-columns: 1fr;
    }
    
    .referral-code-section {
        flex-direction: column;
        text-align: center;
    }
}
</style>

<script>
function copyReferralCode() {
    const code = document.getElementById('profileReferralCode').textContent;
    navigator.clipboard.writeText(code);
    showToast('Referral code copied!', 'success');
}
</script>

<?php require_once 'includes/footer.php'; ?>
