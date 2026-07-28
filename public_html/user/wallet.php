<?php
$pageTitle = 'Fund Wallet';
require_once 'includes/header.php';

$virtualAccount = ['success' => false, 'code' => 'no_gateway', 'message' => 'Wallet funding is temporarily unavailable.'];
try {
    $wallet = new Wallet();
    $virtualAccount = $wallet->getVirtualAccount((int) $currentUser['id']);
} catch (Throwable $e) {
    error_log('Wallet page load failed: ' . $e->getMessage());
}
$balance = $currentUser['balance'] ?? 0.00;
?>

<div class="page-header">
    <h1>Fund Your Wallet</h1>
    <p>Add money via bank transfer to your dedicated account.</p>
</div>

<div class="cards-container wallet-page-grid">
    <div class="card wallet-balance-card">
        <p class="wallet-balance-label">Available Balance</p>
        <h2 class="wallet-balance-value"><?php echo format_price($balance); ?></h2>
        <a href="<?php echo e(url('user/profile-identity.php')); ?>" class="wallet-identity-link">Identity verification →</a>
    </div>

    <?php
    $fundingVariant = 'wallet';
    $fundingPrefix = 'wallet';
    require __DIR__ . '/includes/funding-card.php';
    ?>
</div>

<?php require_once 'includes/footer.php'; ?>
