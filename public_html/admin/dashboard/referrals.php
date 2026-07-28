<?php
$pageTitle = 'Referral System';
require_once '../includes/header.php';

// Initialize Referral class
$referral = new Referral();

// Get admin stats
$stats = $referral->getAdminStats();

// Get top referrers
$topReferrers = $referral->getTopReferrers(10);

// Get settings for display
$signupBonus = floatval(get_setting('referral_signup_bonus', 50));
$refereeBonus = floatval(get_setting('referral_bonus_to_referee', 0));
$firstPurchaseBonus = floatval(get_setting('referral_first_purchase_bonus', 0));
$purchaseCommission = floatval(get_setting('referral_purchase_commission', 1));
$minimumPurchase = floatval(get_setting('referral_minimum_purchase', 100));
$isEnabled = get_setting('referral_enabled', '1') === '1';
?>

<div class="page-header">
    <h1>Referral System</h1>
    <p>Manage and monitor your referral program</p>
</div>

<!-- Settings Summary Card -->
<div class="settings-summary-card">
    <div class="settings-status <?php echo $isEnabled ? 'enabled' : 'disabled'; ?>">
        <span class="status-dot"></span>
        <span class="status-text"><?php echo $isEnabled ? 'System Enabled' : 'System Disabled'; ?></span>
    </div>
    <div class="settings-quick-info">
        <div class="quick-info-item">
            <span class="label">Signup Bonus:</span>
            <span class="value"><?php echo format_price($signupBonus); ?></span>
        </div>
        <div class="quick-info-item">
            <span class="label">Referee Bonus:</span>
            <span class="value"><?php echo $refereeBonus > 0 ? format_price($refereeBonus) : 'None'; ?></span>
        </div>
        <div class="quick-info-item">
            <span class="label">First Purchase:</span>
            <span class="value"><?php echo $firstPurchaseBonus > 0 ? format_price($firstPurchaseBonus) : 'None'; ?></span>
        </div>
        <div class="quick-info-item">
            <span class="label">Commission:</span>
            <span class="value"><?php echo $purchaseCommission > 0 ? $purchaseCommission . '%' : 'None'; ?></span>
        </div>
        <div class="quick-info-item">
            <span class="label">Min Purchase:</span>
            <span class="value"><?php echo format_price($minimumPurchase); ?></span>
        </div>
    </div>
    <a href="referral-settings.php" class="btn-settings">Configure Settings</a>
</div>

<!-- Stats Cards -->
<div class="cards-container">
    <div class="card stat-card">
        <div class="stat-card-top">
            <div>
                <h3>Total Referrals</h3>
                <p><?php echo number_format($stats['total_referrals']); ?></p>
            </div>
            <div class="stat-icon stat-icon-primary">
                <span>&#128101;</span>
            </div>
        </div>
        <div class="stat-card-footer">
            All time referrals
        </div>
    </div>

    <div class="card stat-card">
        <div class="stat-card-top">
            <div>
                <h3>Bonuses Paid</h3>
                <p><?php echo format_price($stats['total_bonuses']); ?></p>
            </div>
            <div class="stat-icon stat-icon-accent">
                <span>&#128176;</span>
            </div>
        </div>
        <div class="stat-card-footer">
            Total amount paid out
        </div>
    </div>
    
    <div class="card stat-card">
        <div class="stat-card-top">
            <div>
                <h3>This Month</h3>
                <p><?php echo number_format($stats['this_month_referrals']); ?></p>
            </div>
            <div class="stat-icon stat-icon-success">
                <span>&#128197;</span>
            </div>
        </div>
        <div class="stat-card-footer text-accent">
            New referrals this month
        </div>
    </div>
    
    <div class="card stat-card">
        <div class="stat-card-top">
            <div>
                <h3>Monthly Bonuses</h3>
                <p><?php echo format_price($stats['this_month_bonuses']); ?></p>
            </div>
            <div class="stat-icon stat-icon-warning">
                <span>&#128178;</span>
            </div>
        </div>
        <div class="stat-card-footer">
            Paid out this month
        </div>
    </div>
</div>

<div class="two-column-layout">
    <!-- Top Referrers -->
    <div class="column">
        <div class="content-card">
            <div class="card-header">
                <h3>Top Referrers</h3>
            </div>
            <div class="card-body">
                <?php if (empty($topReferrers)): ?>
                    <div class="empty-state">
                        <p>No referral data available yet.</p>
                    </div>
                <?php else: ?>
                    <div class="top-referrers-list">
                        <?php foreach ($topReferrers as $index => $referrer): ?>
                        <div class="referrer-item">
                            <div class="referrer-rank"><?php echo $index + 1; ?></div>
                            <div class="referrer-info">
                                <div class="referrer-name">
                                    <?php echo e($referrer['first_name'] . ' ' . $referrer['last_name']); ?>
                                </div>
                                <div class="referrer-code">Code: <?php echo e($referrer['referral_code']); ?></div>
                            </div>
                            <div class="referrer-stats">
                                <div class="stat">
                                    <span class="stat-value"><?php echo number_format($referrer['total_referrals']); ?></span>
                                    <span class="stat-label">Referrals</span>
                                </div>
                                <div class="stat">
                                    <span class="stat-value"><?php echo format_price($referrer['total_earnings']); ?></span>
                                    <span class="stat-label">Earned</span>
                                </div>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
    
    <!-- Recent Bonuses -->
    <div class="column">
        <div class="content-card">
            <div class="card-header">
                <h3>Recent Bonuses</h3>
            </div>
            <div class="card-body">
                <?php if (empty($stats['recent_bonuses'])): ?>
                    <div class="empty-state">
                        <p>No bonuses have been credited yet.</p>
                    </div>
                <?php else: ?>
                    <div class="recent-bonuses-list">
                        <?php foreach ($stats['recent_bonuses'] as $bonus): ?>
                        <div class="bonus-item">
                            <div class="bonus-icon">&#127873;</div>
                            <div class="bonus-info">
                                <div class="bonus-title">
                                    <?php echo e($bonus['referrer_name'] . ' ' . $bonus['referrer_lastname']); ?>
                                    <span class="bonus-type"><?php echo ucwords(str_replace('_', ' ', $bonus['type'])); ?></span>
                                </div>
                                <div class="bonus-detail">
                                    Referred: <?php echo e($bonus['referred_name'] . ' ' . $bonus['referred_lastname']); ?>
                                </div>
                                <div class="bonus-date">
                                    <?php echo date('M d, Y H:i', strtotime($bonus['credited_at'])); ?>
                                </div>
                            </div>
                            <div class="bonus-amount">
                                +<?php echo format_price($bonus['amount']); ?>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<style>
/* Referral System Admin Styles */
.settings-summary-card {
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    border-radius: 10px;
    padding: 20px 25px;
    margin-bottom: 25px;
    display: flex;
    justify-content: space-between;
    align-items: center;
    flex-wrap: wrap;
    gap: 15px;
}

.settings-status {
    display: flex;
    align-items: center;
    gap: 8px;
    color: white;
    font-weight: 500;
}

.status-dot {
    width: 12px;
    height: 12px;
    border-radius: 50%;
    background: #dc3545;
    animation: pulse 2s infinite;
}

.settings-status.enabled .status-dot {
    background: #28a745;
}

@keyframes pulse {
    0%, 100% { opacity: 1; }
    50% { opacity: 0.5; }
}

.settings-quick-info {
    display: flex;
    gap: 25px;
}

.quick-info-item {
    color: white;
}

.quick-info-item .label {
    opacity: 0.9;
    margin-right: 5px;
}

.quick-info-item .value {
    font-weight: 600;
}

.btn-settings {
    background: white;
    color: #667eea;
    padding: 10px 20px;
    border-radius: 6px;
    text-decoration: none;
    font-weight: 500;
    transition: all 0.3s;
}

.btn-settings:hover {
    background: #f8f9fa;
    transform: translateY(-2px);
}

.two-column-layout {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 25px;
    margin-top: 25px;
}

.content-card {
    background: white;
    border-radius: 10px;
    box-shadow: 0 2px 10px rgba(0,0,0,0.1);
    overflow: hidden;
}

.card-header {
    padding: 20px;
    border-bottom: 1px solid #eee;
}

.card-header h3 {
    margin: 0;
    color: #333;
}

.card-body {
    padding: 20px;
}

/* Top Referrers List */
.top-referrers-list {
    display: flex;
    flex-direction: column;
    gap: 15px;
}

.referrer-item {
    display: flex;
    align-items: center;
    gap: 15px;
    padding: 15px;
    background: #f8f9fa;
    border-radius: 8px;
    transition: background 0.3s;
}

.referrer-item:hover {
    background: #e9ecef;
}

.referrer-rank {
    width: 35px;
    height: 35px;
    background: #667eea;
    color: white;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    font-weight: bold;
}

.referrer-item:nth-child(1) .referrer-rank {
    background: #FFD700;
    color: #333;
}

.referrer-item:nth-child(2) .referrer-rank {
    background: #C0C0C0;
    color: #333;
}

.referrer-item:nth-child(3) .referrer-rank {
    background: #CD7F32;
    color: white;
}

.referrer-info {
    flex: 1;
}

.referrer-name {
    font-weight: 600;
    color: #333;
    margin-bottom: 3px;
}

.referrer-code {
    font-size: 0.85em;
    color: #666;
}

.referrer-stats {
    display: flex;
    gap: 20px;
    text-align: center;
}

.referrer-stats .stat {
    display: flex;
    flex-direction: column;
}

.stat-value {
    font-weight: 600;
    color: #667eea;
}

.stat-label {
    font-size: 0.75em;
    color: #666;
}

/* Recent Bonuses List */
.recent-bonuses-list {
    display: flex;
    flex-direction: column;
    gap: 15px;
}

.bonus-item {
    display: flex;
    align-items: center;
    gap: 15px;
    padding: 15px;
    background: #f8f9fa;
    border-radius: 8px;
    border-left: 4px solid #28a745;
}

.bonus-icon {
    font-size: 1.5em;
}

.bonus-info {
    flex: 1;
}

.bonus-title {
    font-weight: 600;
    color: #333;
    display: flex;
    align-items: center;
    gap: 10px;
}

.bonus-type {
    font-size: 0.75em;
    padding: 2px 8px;
    background: #667eea;
    color: white;
    border-radius: 12px;
    font-weight: normal;
}

.bonus-detail {
    font-size: 0.9em;
    color: #666;
    margin-top: 3px;
}

.bonus-date {
    font-size: 0.8em;
    color: #999;
    margin-top: 2px;
}

.bonus-amount {
    font-weight: bold;
    color: #28a745;
    font-size: 1.1em;
}

.empty-state {
    text-align: center;
    padding: 40px 20px;
    color: #666;
}

/* Responsive */
@media (max-width: 992px) {
    .two-column-layout {
        grid-template-columns: 1fr;
    }
    
    .settings-summary-card {
        flex-direction: column;
        text-align: center;
    }
    
    .settings-quick-info {
        justify-content: center;
    }
}

@media (max-width: 576px) {
    .referrer-stats {
        flex-direction: column;
        gap: 5px;
    }
    
    .referrer-item {
        flex-wrap: wrap;
    }
}
</style>

<?php require_once '../includes/footer.php'; ?>
