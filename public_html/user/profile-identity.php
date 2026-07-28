<?php
$pageTitle = 'Identity Verification';
require_once 'includes/header.php';
?>

<div class="page-header">
    <h1>Identity Verification</h1>
    <p>Required for automated wallet funding via bank transfer. Submit one ID only — BVN or NIN.</p>
</div>

<div class="form-container identity-card">
    <?php if (!empty($currentUser['has_kyc'])): ?>
    <div class="profile-row">
        <span>ID type</span>
        <strong class="uppercase"><?php echo e(strtoupper((string) ($currentUser['kyc_id_type'] ?? '—'))); ?></strong>
    </div>
    <div class="profile-row">
        <span><?php echo e(strtoupper((string) ($currentUser['kyc_id_type'] ?? 'ID'))); ?></span>
        <strong class="font-mono"><?php echo e($currentUser['kyc_id_masked'] ?? '—'); ?></strong>
    </div>
    <div class="profile-row">
        <span>Submitted</span>
        <strong><?php echo !empty($currentUser['kyc_submitted_at']) ? e(date('M j, Y', strtotime((string) $currentUser['kyc_submitted_at']))) : '—'; ?></strong>
    </div>
    <div class="profile-row">
        <span>Funding account</span>
        <strong class="<?php echo !empty($currentUser['has_virtual_account']) ? 'identity-status--ok' : 'identity-status--pending'; ?>">
            <?php echo !empty($currentUser['has_virtual_account']) ? 'Active' : 'Pending'; ?>
        </strong>
    </div>
    <?php if (!empty($currentUser['has_virtual_account'])): ?>
    <p class="identity-note">Identity cannot be changed after your funding account is created.</p>
    <?php else: ?>
    <a href="<?php echo e(url('user/wallet.php')); ?>" class="btn-submit" style="display:inline-block;width:auto;margin-top:16px;text-decoration:none;">View wallet funding</a>
    <?php endif; ?>
    <?php else: ?>
    <p>You have not verified your identity yet.</p>
    <a href="<?php echo e(url('user/wallet.php')); ?>" class="btn-submit" style="display:inline-block;width:auto;margin-top:16px;text-decoration:none;">Verify on Wallet</a>
    <?php endif; ?>

    <p style="margin-top: 24px;"><a href="<?php echo e(url('user/profile.php')); ?>">&larr; Back to profile</a></p>
</div>

<?php require_once 'includes/footer.php'; ?>
