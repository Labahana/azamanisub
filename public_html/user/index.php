<?php
$pageTitle = 'Dashboard';
require_once 'includes/header.php';

// Fetch user's wallet balance
$balance = $currentUser['balance'] ?? 0.00;
$referralEarnings = $currentUser['referral_earnings'] ?? 0.00;

// Fetch virtual account for funding details
$virtualAccount = ['success' => false, 'code' => 'no_gateway', 'message' => 'Wallet funding is temporarily unavailable.'];
try {
    $wallet = new Wallet();
    $virtualAccount = $wallet->getVirtualAccount((int) $currentUser['id']);
} catch (Throwable $e) {
    error_log('Dashboard wallet load failed: ' . $e->getMessage());
}
?>

<div class="page-header">
    <h1>Dashboard</h1>
    <p>Welcome back, <?php echo e($currentUser['first_name']); ?>!</p>
</div>

<!-- Wallet Balance + Funding Details Cards -->
<div class="cards-container">
    <div class="card wallet-card">
        <div class="card-icon wallet"></div>
        <div class="card-content">
            <p>Main Balance</p>
            <h3><?php echo format_price($balance); ?></h3>
            <p class="wallet-stat-label">Total Referral Earnings</p>
            <p class="wallet-stat-value"><?php echo format_price($referralEarnings); ?></p>
            <p class="wallet-stat-note">All referral rewards are credited to your main wallet</p>
        </div>
        <a href="<?php echo e(url('user/wallet.php')); ?>" class="card-action">Fund Wallet &rarr;</a>
    </div>

    <?php
    $fundingVariant = 'dashboard';
    $fundingPrefix = 'dash';
    require __DIR__ . '/includes/funding-card.php';
    ?>
</div>

<!-- Service Grid -->
<div class="section-header">
    <h2>Our Services</h2>
    <p>Choose a service to get started.</p>
</div>
<div class="service-grid">
    <a href="<?php echo e(url('user/airtime.php')); ?>" class="service-card">
        <div class="service-icon airtime"></div>
        <h4>Buy Airtime</h4>
    </a>
    <a href="<?php echo e(url('user/data.php')); ?>" class="service-card">
        <div class="service-icon data"></div>
        <h4>Buy Data</h4>
    </a>
    <a href="<?php echo e(url('user/cable.php')); ?>" class="service-card">
        <div class="service-icon cable"></div>
        <h4>Cable TV</h4>
    </a>
    <a href="<?php echo e(url('user/electricity.php')); ?>" class="service-card">
        <div class="service-icon electricity"></div>
        <h4>Electricity Bill</h4>
    </a>
    <a href="<?php echo e(url('user/exam.php')); ?>" class="service-card">
        <div class="service-icon exam"></div>
        <h4>Exam PINs</h4>
    </a>
    <a href="<?php echo e(url('user/wallet.php')); ?>" class="service-card">
        <div class="service-icon funding"></div>
        <h4>Fund Wallet</h4>
    </a>
</div>

<?php require_once 'includes/footer.php'; ?>

<style>
/* Wallet card stats */
.wallet-stat-label {
    margin: 14px 0 4px;
    font-size: 12px;
    color: #6c757d;
    font-weight: 600;
    text-transform: uppercase;
    letter-spacing: 0.4px;
}
.wallet-stat-value {
    margin: 0;
    font-size: 1.15rem;
    font-weight: 700;
    color: #667eea;
}
.wallet-stat-note {
    margin: 8px 0 0;
    font-size: 11px;
    color: #888;
    line-height: 1.4;
}

/* Service Icon with Logo */
.service-icon-logo {
    width: 48px;
    height: 48px;
    margin: 0 auto 10px auto;
    border-radius: 50%;
    background-color: #f0f2f5;
    display: flex;
    align-items: center;
    justify-content: center;
    overflow: hidden;
}
.service-icon-logo img {
    width: 100%;
    height: 100%;
    object-fit: contain;
    padding: 4px;
}
</style>

<?php
// Fetch welcome notification settings
$admin = new Admin();
$welcomeSettings = $admin->getSettings();
$showWelcome = ($welcomeSettings['welcome_notification_enabled'] ?? '0') == '1';
$welcomeTitle = $welcomeSettings['welcome_title'] ?? 'Welcome Back!';
$welcomeMessage = $welcomeSettings['welcome_message'] ?? '';
$siteName = $welcomeSettings['site_name'] ?? SITE_NAME;

// Check if we should show notification (only once per session)
$showNotification = $showWelcome && !isset($_SESSION['welcome_shown']);
if ($showNotification) {
    $_SESSION['welcome_shown'] = true;
}
?>

<?php if ($showNotification): ?>
<!-- Welcome Notification Modal -->
<div id="welcomeModal" class="welcome-modal-overlay">
    <div class="welcome-modal">
        <div class="welcome-modal-header">
            <img src="<?php echo e(url('assets/images/logo.jpg')); ?>" alt="Logo" class="welcome-logo" onerror="this.style.display='none'">
            <h2><?php echo e($welcomeTitle); ?>, <?php echo e($currentUser['first_name']); ?>!</h2>
        </div>
        <div class="welcome-modal-body">
            <p class="site-name">Welcome to <strong><?php echo e($siteName); ?></strong></p>
            <?php if (!empty($welcomeMessage)): ?>
            <div class="admin-message">
                <span class="message-icon">📢</span>
                <div class="message-content"><?php echo nl2br(e($welcomeMessage)); ?></div>
            </div>
            <?php endif; ?>
        </div>
        <div class="welcome-modal-footer">
            <button onclick="closeWelcomeModal()" class="welcome-btn">Continue to Dashboard</button>
        </div>
    </div>
</div>

<style>
.welcome-modal-overlay {
    position: fixed;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    background: rgba(0, 0, 0, 0.6);
    display: flex;
    justify-content: center;
    align-items: center;
    z-index: 9999;
    animation: fadeIn 0.3s ease;
}
@keyframes fadeIn {
    from { opacity: 0; }
    to { opacity: 1; }
}
.welcome-modal {
    background: white;
    border-radius: 16px;
    max-width: 420px;
    width: 90%;
    text-align: center;
    overflow: hidden;
    box-shadow: 0 20px 60px rgba(0,0,0,0.3);
    animation: slideUp 0.4s ease;
}
@keyframes slideUp {
    from { transform: translateY(30px); opacity: 0; }
    to { transform: translateY(0); opacity: 1; }
}
.welcome-modal-header {
    background: linear-gradient(135deg, var(--primary-color), var(--primary-hover, #005bb5));
    padding: 30px 25px 25px;
    color: white;
}
.welcome-logo {
    width: 70px;
    height: 70px;
    border-radius: 50%;
    background: white;
    padding: 8px;
    margin-bottom: 15px;
    object-fit: contain;
}
.welcome-modal-header h2 {
    margin: 0;
    font-size: 22px;
    font-weight: 600;
}
.welcome-modal-body {
    padding: 25px;
}
.welcome-modal-body .site-name {
    font-size: 16px;
    color: #555;
    margin-bottom: 20px;
}
.admin-message {
    background: linear-gradient(135deg, #fff8e1, #fff3cd);
    border-left: 4px solid #ffc107;
    padding: 15px;
    border-radius: 8px;
    display: flex;
    align-items: flex-start;
    gap: 12px;
    text-align: left;
}
.admin-message .message-icon {
    font-size: 20px;
}
.admin-message .message-content {
    font-size: 14px;
    color: #856404;
    line-height: 1.5;
}
.welcome-modal-footer {
    padding: 0 25px 25px;
}
.welcome-btn {
    width: 100%;
    padding: 14px 24px;
    background: var(--primary-color);
    color: white;
    border: none;
    border-radius: 8px;
    font-size: 16px;
    font-weight: 600;
    cursor: pointer;
    transition: background 0.2s, transform 0.1s;
}
.welcome-btn:hover {
    background: var(--primary-hover, #005bb5);
    transform: translateY(-1px);
}
</style>

<script>
function closeWelcomeModal() {
    document.getElementById('welcomeModal').style.display = 'none';
}

// Close modal when clicking outside
document.getElementById('welcomeModal')?.addEventListener('click', function(e) {
    if (e.target === this) closeWelcomeModal();
});
</script>
<?php endif; ?>

<!-- WhatsApp Support Button -->
<style>
.whatsapp-float {
    position: fixed;
    bottom: 20px;
    right: 20px;
    width: 60px;
    height: 60px;
    background: #25D366;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    box-shadow: 0 4px 12px rgba(0,0,0,0.3);
    z-index: 9999;
    transition: transform 0.3s, box-shadow 0.3s;
    text-decoration: none;
}
.whatsapp-float:hover {
    transform: scale(1.1);
    box-shadow: 0 6px 20px rgba(0,0,0,0.4);
}
.whatsapp-float svg {
    width: 32px;
    height: 32px;
    fill: white;
}
</style>
<a href="https://wa.me/2348074084402?text=Hello%2C%20I%20need%20support%20with%20my%20account" target="_blank" class="whatsapp-float" title="Chat with us on WhatsApp">
    <svg viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg">
        <path d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51-.173-.008-.371-.01-.57-.01-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347m-5.421 7.403h-.004a9.87 9.87 0 01-5.031-1.378l-.361-.214-3.741.982.998-3.648-.235-.374a9.86 9.86 0 01-1.51-5.26c.001-5.45 4.436-9.884 9.888-9.884 2.64 0 5.122 1.03 6.988 2.898a9.825 9.825 0 012.893 6.994c-.003 5.45-4.437 9.884-9.885 9.884m8.413-18.297A11.815 11.815 0 0012.05 0C5.495 0 .16 5.335.157 11.892c0 2.096.547 4.142 1.588 5.945L.057 24l6.305-1.654a11.882 11.882 0 005.683 1.448h.005c6.554 0 11.89-5.335 11.893-11.893a11.821 11.821 0 00-3.48-8.413z"/>
    </svg>
</a>
