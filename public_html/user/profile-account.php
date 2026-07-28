<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/config/autoload.php';

Security::initSession();
Auth::requireUser();

$user = Auth::user();
if (!$user) {
    redirect(url('auth/login.php'));
}

$memberSince = $user['created_at']
    ? date('M j, Y', strtotime((string) $user['created_at']))
    : '—';

$activeNav        = 'profile';
$profileActiveKey = 'account';
$pageTitle        = 'Account';

require __DIR__ . '/includes/header.php';
?>
<div class="settings-hub max-w-lg mx-auto">
    <?php require __DIR__ . '/includes/profile-back.php'; ?>
    <div class="glass-card p-5 sm:p-6">
        <div class="profile-info-row">
            <span class="key">User ID</span>
            <span class="val font-mono text-sm">#<?= (int) $user['id'] ?></span>
        </div>
        <div class="profile-info-row">
            <span class="key">Email</span>
            <span class="val"><?= e($user['email']) ?></span>
        </div>
        <div class="profile-info-row">
            <span class="key">Account type</span>
            <span class="val capitalize"><?= e($user['role'] ?? 'user') ?></span>
        </div>
        <div class="profile-info-row">
            <span class="key">Status</span>
            <span class="val capitalize"><?= e($user['status'] ?? 'active') ?></span>
        </div>
        <div class="profile-info-row">
            <span class="key">Referral code</span>
            <span class="val flex items-center gap-2">
                <span class="font-mono"><?= e($user['referral_code'] ?? '—') ?></span>
                <?php if (!empty($user['referral_code'])): ?>
                <button type="button" class="profile-copy-btn" data-copy="<?= e($user['referral_code']) ?>">Copy</button>
                <?php endif; ?>
            </span>
        </div>
        <div class="profile-info-row">
            <span class="key">Wallet balance</span>
            <span class="val text-indigo-600 font-semibold" data-wallet-balance><?= format_money((float) $user['wallet_balance']) ?></span>
        </div>
        <div class="profile-info-row">
            <span class="key">Member since</span>
            <span class="val"><?= e($memberSince) ?></span>
        </div>
        <div class="pt-4 flex flex-wrap gap-3">
            <a href="<?= url('user/wallet.php') ?>" class="btn-secondary text-sm">Fund Wallet</a>
            <a href="<?= url('user/referrals.php') ?>" class="btn-secondary text-sm">Referrals</a>
            <a href="<?= url('user/transactions.php') ?>" class="btn-secondary text-sm">Transactions</a>
        </div>
    </div>
</div>
<script>
document.querySelectorAll('[data-copy]').forEach((btn) => {
  btn.addEventListener('click', async () => {
    try {
      await navigator.clipboard.writeText(btn.dataset.copy || '');
      VTU.toast('Copied to clipboard!', 'success');
    } catch {
      VTU.toast('Could not copy.', 'error');
    }
  });
});
</script>
<?php require __DIR__ . '/includes/footer.php';
