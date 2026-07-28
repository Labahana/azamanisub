<?php
$pageTitle = 'My Referrals';
require_once 'includes/header.php';

// Initialize Referral class
$referral = new Referral();

// Get user's referral stats
$stats = $referral->getUserStats($currentUser['id']);

// Get user's referrals list
$page = isset($_GET['page']) ? max(1, intval($_GET['page'])) : 1;
$referralsData = $referral->getUserReferrals($currentUser['id'], $page, 10);

// Generate referral link
$referralLink = url('auth/register.php?ref=' . urlencode($currentUser['referral_code']));

// Get settings for display (all from admin referral-settings)
$refSettings = $referral->getPublicSettings();
$signupBonus = $refSettings['signup_bonus'];
$refereeBonus = $refSettings['bonus_to_referee'];
$firstPurchaseBonus = $refSettings['first_purchase_bonus'];
$purchaseCommission = $refSettings['purchase_commission'];
$minimumPurchase = $refSettings['minimum_purchase'];
$referralEnabled = $refSettings['enabled'];
?>

<div class="page-header">
    <h1>My Referrals</h1>
    <p><?php echo $referralEnabled ? 'Invite friends and earn rewards' : 'Referral program is currently unavailable'; ?></p>
</div>

<?php if (!$referralEnabled): ?>
<div class="alert alert-warning" style="background:#fff3cd;color:#856404;padding:16px 20px;border-radius:10px;margin-bottom:20px;border:1px solid #ffeeba;">
    The referral program is temporarily disabled. Please check back later.
</div>
<?php endif; ?>

<!-- Referral Stats Cards -->
<div class="cards-container">
    <div class="card stat-card">
        <div class="card-icon referrals"></div>
        <div class="card-content">
            <p>Total Referrals</p>
            <h3><?php echo number_format($stats['total_referrals']); ?></h3>
        </div>
    </div>
    
    <div class="card stat-card">
        <div class="card-icon active"></div>
        <div class="card-content">
            <p>Active Referrals</p>
            <h3><?php echo number_format($stats['active_referrals']); ?></h3>
        </div>
    </div>
    
    <div class="card stat-card earnings">
        <div class="card-icon earnings"></div>
        <div class="card-content">
            <p>Total Earnings</p>
            <h3><?php echo format_price($stats['total_earnings']); ?></h3>
        </div>
    </div>
    
    <div class="card stat-card">
        <div class="card-icon monthly"></div>
        <div class="card-content">
            <p>This Month</p>
            <h3><?php echo format_price($stats['this_month_earnings']); ?></h3>
        </div>
    </div>
</div>

<!-- Referral Code Section -->
<div class="referral-section">
    <div class="referral-card">
        <h3>Your Referral Code</h3>
        <div class="referral-code-box">
            <span class="referral-code" id="referralCode"><?php echo e($currentUser['referral_code']); ?></span>
            <button class="btn-copy" onclick="copyToClipboard('referralCode', 'Code copied!')">
                <span>&#128203;</span> Copy
            </button>
        </div>
        
        <h4>Your Referral Link</h4>
        <div class="referral-link-box">
            <input type="text" id="referralLink" value="<?php echo e($referralLink); ?>" readonly>
            <button class="btn-copy" onclick="copyToClipboard('referralLink', 'Link copied!')">
                <span>&#128203;</span> Copy Link
            </button>
        </div>
        
        <div class="share-buttons">
            <a href="https://wa.me/?text=<?php echo urlencode('Join me on ' . SITE_NAME . ' and get amazing discounts! Use my referral code: ' . $currentUser['referral_code'] . ' or sign up here: ' . $referralLink); ?>" 
               class="btn-share whatsapp" target="_blank">
                <span>&#128246;</span> Share on WhatsApp
            </a>
            <a href="https://www.facebook.com/sharer/sharer.php?u=<?php echo urlencode($referralLink); ?>" 
               class="btn-share facebook" target="_blank">
                <span>&#128172;</span> Share on Facebook
            </a>
            <a href="https://twitter.com/intent/tweet?text=<?php echo urlencode('Join me on ' . SITE_NAME . '! Use my referral code: ' . $currentUser['referral_code']); ?>&url=<?php echo urlencode($referralLink); ?>" 
               class="btn-share twitter" target="_blank">
                <span>&#128037;</span> Share on Twitter
            </a>
        </div>
    </div>
    
    <!-- How It Works -->
    <div class="referral-info-card">
        <h3>How It Works</h3>
        <div class="steps">
            <div class="step">
                <div class="step-number">1</div>
                <div class="step-content">
                    <h4>Share Your Code</h4>
                    <p>Share your unique referral code or link with friends and family</p>
                </div>
            </div>
            <div class="step">
                <div class="step-number">2</div>
                <div class="step-content">
                    <h4>Friends Sign Up</h4>
                    <p>They register using your referral code or link</p>
                </div>
            </div>
            <div class="step">
                <div class="step-number">3</div>
                <div class="step-content">
                    <h4>Earn Rewards</h4>
                    <?php if ($signupBonus > 0): ?>
                    <p>Earn <strong><?php echo format_price($signupBonus); ?></strong> for each friend who signs up</p>
                    <?php endif; ?>
                    <?php if ($firstPurchaseBonus > 0): ?>
                    <p>Earn <strong><?php echo format_price($firstPurchaseBonus); ?></strong> when they make their first purchase</p>
                    <?php endif; ?>
                    <?php if ($purchaseCommission > 0): ?>
                    <p>Earn <strong><?php echo $purchaseCommission; ?>%</strong> commission on their purchases<?php echo $minimumPurchase > 0 ? ' (min. ' . format_price($minimumPurchase) . ')' : ''; ?></p>
                    <?php endif; ?>
                    <?php if ($signupBonus <= 0 && $firstPurchaseBonus <= 0 && $purchaseCommission <= 0): ?>
                    <p>Earn rewards when your referrals sign up and make purchases</p>
                    <?php endif; ?>
                    <?php if ($refereeBonus > 0): ?>
                    <p class="bonus-note">Your friends also get <strong><?php echo format_price($refereeBonus); ?></strong> welcome bonus!</p>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Referrals List -->
<div class="referrals-list-section">
    <h3>Your Referred Users</h3>
    
    <?php if (empty($referralsData['referrals'])): ?>
        <div class="empty-state">
            <div class="empty-icon">&#127873;</div>
            <h4>No Referrals Yet</h4>
            <p>Start sharing your referral code to earn rewards!</p>
        </div>
    <?php else: ?>
        <div class="table-container">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Name</th>
                        <th>Phone</th>
                        <th>Joined Date</th>
                        <th>Earnings From User</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($referralsData['referrals'] as $ref): ?>
                    <tr>
                        <td><?php echo e($ref['first_name'] . ' ' . $ref['last_name']); ?></td>
                        <td><?php echo e($ref['phone']); ?></td>
                        <td><?php echo date('M d, Y', strtotime($ref['created_at'])); ?></td>
                        <td><?php echo format_price($ref['earnings_from_user']); ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        
        <!-- Pagination -->
        <?php if ($referralsData['pages'] > 1): ?>
        <div class="pagination">
            <?php if ($page > 1): ?>
                <a href="?page=<?php echo $page - 1; ?>" class="btn-page">&laquo; Previous</a>
            <?php endif; ?>
            
            <?php for ($i = 1; $i <= $referralsData['pages']; $i++): ?>
                <?php if ($i == $page): ?>
                    <span class="btn-page active"><?php echo $i; ?></span>
                <?php else: ?>
                    <a href="?page=<?php echo $i; ?>" class="btn-page"><?php echo $i; ?></a>
                <?php endif; ?>
            <?php endfor; ?>
            
            <?php if ($page < $referralsData['pages']): ?>
                <a href="?page=<?php echo $page + 1; ?>" class="btn-page">Next &raquo;</a>
            <?php endif; ?>
        </div>
        <?php endif; ?>
    <?php endif; ?>
</div>

<style>
/* Referral Page Styles */
.referral-section {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 20px;
    margin-bottom: 30px;
}

.referral-card,
.referral-info-card {
    background: #fff;
    border-radius: 10px;
    padding: 25px;
    box-shadow: 0 2px 10px rgba(0,0,0,0.1);
}

.referral-card h3,
.referral-info-card h3 {
    margin-bottom: 20px;
    color: #333;
}

.referral-code-box {
    display: flex;
    align-items: center;
    gap: 10px;
    margin-bottom: 20px;
}

.referral-code {
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    color: white;
    padding: 15px 30px;
    border-radius: 8px;
    font-size: 1.5em;
    font-weight: bold;
    letter-spacing: 2px;
    font-family: monospace;
}

.referral-link-box {
    display: flex;
    gap: 10px;
    margin-bottom: 20px;
}

.referral-link-box input {
    flex: 1;
    padding: 12px;
    border: 1px solid #ddd;
    border-radius: 6px;
    font-size: 0.9em;
    background: #f8f9fa;
}

.btn-copy {
    padding: 12px 20px;
    background: #667eea;
    color: white;
    border: none;
    border-radius: 6px;
    cursor: pointer;
    display: flex;
    align-items: center;
    gap: 5px;
    transition: background 0.3s;
}

.btn-copy:hover {
    background: #5a6fd6;
}

.share-buttons {
    display: flex;
    gap: 10px;
    flex-wrap: wrap;
}

.btn-share {
    padding: 10px 15px;
    border-radius: 6px;
    text-decoration: none;
    color: white;
    display: flex;
    align-items: center;
    gap: 5px;
    font-size: 0.9em;
    transition: opacity 0.3s;
}

.btn-share:hover {
    opacity: 0.9;
}

.btn-share.whatsapp {
    background: #25D366;
}

.btn-share.facebook {
    background: #4267B2;
}

.btn-share.twitter {
    background: #1DA1F2;
}

/* Steps */
.steps {
    display: flex;
    flex-direction: column;
    gap: 20px;
}

.step {
    display: flex;
    gap: 15px;
    align-items: flex-start;
}

.step-number {
    width: 35px;
    height: 35px;
    background: #667eea;
    color: white;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    font-weight: bold;
    flex-shrink: 0;
}

.step-content h4 {
    margin-bottom: 5px;
    color: #333;
}

.step-content p {
    color: #666;
    font-size: 0.95em;
}

.bonus-note {
    color: #28a745;
    font-weight: 500;
    margin-top: 5px;
}

/* Referrals List */
.referrals-list-section {
    background: #fff;
    border-radius: 10px;
    padding: 25px;
    box-shadow: 0 2px 10px rgba(0,0,0,0.1);
}

.referrals-list-section h3 {
    margin-bottom: 20px;
    color: #333;
}

.empty-state {
    text-align: center;
    padding: 50px 20px;
}

.empty-icon {
    font-size: 4em;
    margin-bottom: 15px;
}

.empty-state h4 {
    color: #333;
    margin-bottom: 10px;
}

.empty-state p {
    color: #666;
}

/* Pagination */
.pagination {
    display: flex;
    justify-content: center;
    gap: 5px;
    margin-top: 20px;
}

.btn-page {
    padding: 8px 15px;
    border: 1px solid #ddd;
    border-radius: 5px;
    text-decoration: none;
    color: #667eea;
    transition: all 0.3s;
}

.btn-page:hover {
    background: #667eea;
    color: white;
    border-color: #667eea;
}

.btn-page.active {
    background: #667eea;
    color: white;
    border-color: #667eea;
}

/* Responsive */
@media (max-width: 768px) {
    .referral-section {
        grid-template-columns: 1fr;
    }
    
    .share-buttons {
        flex-direction: column;
    }
    
    .referral-code {
        font-size: 1.2em;
        padding: 12px 20px;
    }
}
</style>

<script>
function copyToClipboard(elementId, message) {
    const element = document.getElementById(elementId);
    
    if (element.tagName === 'INPUT') {
        element.select();
        element.setSelectionRange(0, 99999);
        navigator.clipboard.writeText(element.value);
    } else {
        navigator.clipboard.writeText(element.textContent);
    }
    
    showToast(message, 'success');
}
</script>

<?php require_once 'includes/footer.php'; ?>
