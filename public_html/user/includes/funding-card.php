<?php
/**
 * Shared funding / KYC card for dashboard and wallet.
 *
 * Expects: $currentUser, $virtualAccount
 * Optional: $fundingVariant ('dashboard'|'wallet'), $fundingPrefix
 */

$virtualAccount = $virtualAccount ?? ['success' => false];
$fundingVariant = $fundingVariant ?? 'dashboard';
$fundingPrefix = $fundingPrefix ?? ($fundingVariant === 'wallet' ? 'wallet' : 'dash');

$vaCode = (string) ($virtualAccount['code'] ?? '');
$kycRequired = $vaCode === 'kyc_required';
$noGateway = $vaCode === 'no_gateway';
$vaFailed = $vaCode === 'va_failed';
$gatewayInactive = !empty($virtualAccount['gateway_inactive']);
$showKycForm = $kycRequired && empty($currentUser['has_virtual_account']);
$showVaPending = empty($currentUser['has_virtual_account']) && !$kycRequired && !$noGateway && !$gatewayInactive && !$vaFailed && empty($virtualAccount['account_number']);
$showKycPending = !empty($currentUser['has_kyc']) && empty($currentUser['has_virtual_account']) && ($noGateway || $gatewayInactive);
$showVaFailed = empty($currentUser['has_virtual_account']) && ($vaFailed || (!empty($virtualAccount['message']) && !$kycRequired && !$noGateway && !$gatewayInactive && !$showKycForm));

$allAccounts = [];
if (!empty($virtualAccount['account_number'])) {
    $allAccounts = $virtualAccount['all_accounts'] ?? [[
        'bank_name' => $virtualAccount['bank_name'] ?? '',
        'account_number' => $virtualAccount['account_number'],
        'account_name' => $virtualAccount['account_name'] ?? '',
    ]];
}

$hasAccounts = $allAccounts !== [];
$isCompact = $fundingVariant === 'dashboard';
$cardClass = $fundingVariant === 'dashboard' ? 'card funding-details-card' : 'card funding-wallet-card';
?>
<div class="<?php echo e($cardClass); ?>" data-funding-card data-prefix="<?php echo e($fundingPrefix); ?>">
    <div class="funding-card-header">
        <span class="funding-icon"><?php echo $hasAccounts ? '🏦' : ($showVaPending ? '⏳' : '🔒'); ?></span>
        <div>
            <h4><?php echo $hasAccounts ? 'Fund Wallet' : ($showKycForm ? 'Verify to Fund' : 'Fund Wallet'); ?></h4>
            <?php if (!$isCompact): ?>
            <p class="funding-subtitle">
                <?php echo $hasAccounts
                    ? 'Transfer to your dedicated account — credited automatically'
                    : ($showKycForm
                        ? 'Submit BVN or NIN to unlock your personal bank account'
                        : ($showVaPending
                            ? 'Your funding account is being set up — refresh in a moment'
                            : 'Transfer to fund your wallet instantly')); ?>
            </p>
            <?php elseif (!$hasAccounts): ?>
            <p class="funding-subtitle"><?php echo $showKycForm ? 'Verify identity to get funding details' : 'Bank details appear here once ready'; ?></p>
            <?php else: ?>
            <p class="funding-subtitle">Transfer to fund your wallet instantly</p>
            <?php endif; ?>
        </div>
        <?php if ($hasAccounts): ?>
        <span class="funding-badge funding-badge--live">Active</span>
        <?php elseif ($showKycPending): ?>
        <span class="funding-badge funding-badge--pending">Pending</span>
        <?php endif; ?>
    </div>

    <div class="funding-card-body">
        <?php if ($showKycForm): ?>
        <div class="funding-kyc">
            <?php if (!$isCompact): ?>
            <p class="funding-kyc__lead">Enter <strong>either</strong> BVN or NIN (11 digits). Providers accept one ID only.</p>
            <?php endif; ?>
            <?php if ($gatewayInactive): ?>
            <p class="funding-kyc__note">Your ID is saved immediately. Bank details appear once the payment gateway is activated.</p>
            <?php endif; ?>

            <form class="funding-kyc__form" id="kyc-form-<?php echo e($fundingPrefix); ?>" data-kyc-form action="<?php echo e(url('ajax/update-kyc.php')); ?>" method="post">
                <?php Security::getCsrfInput(); ?>
                <div class="funding-kyc__type" role="group" aria-label="ID type">
                    <label class="funding-kyc__pill">
                        <input type="radio" name="id_type" value="bvn" class="kyc-type-radio" checked>
                        <span>BVN</span>
                    </label>
                    <label class="funding-kyc__pill">
                        <input type="radio" name="id_type" value="nin" class="kyc-type-radio">
                        <span>NIN</span>
                    </label>
                </div>
                <div class="funding-kyc__field">
                    <label class="funding-kyc__label" data-kyc-label for="<?php echo e($fundingPrefix); ?>-id-number">BVN number</label>
                    <input type="text"
                           name="id_number"
                           id="<?php echo e($fundingPrefix); ?>-id-number"
                           class="form-control kyc-id-number"
                           placeholder="21234567890"
                           inputmode="numeric"
                           maxlength="11"
                           pattern="\d{11}"
                           autocomplete="off"
                           required>
                    <?php if (!$isCompact): ?>
                    <p class="funding-kyc__hint" data-kyc-hint>Bank Verification Number</p>
                    <?php endif; ?>
                </div>
                <label class="funding-kyc__consent">
                    <input type="checkbox" name="consent" value="1" required>
                    <span><?php echo $isCompact ? 'I confirm this ID is mine.' : 'I confirm this ID belongs to me and is accurate.'; ?></span>
                </label>
                <button type="submit" class="btn-submit funding-kyc__submit">Verify &amp; Get Account</button>
            </form>
        </div>

        <?php elseif ($hasAccounts): ?>
        <div class="funding-accounts">
            <?php if (count($allAccounts) > 1): ?>
            <div class="funding-bank-tabs">
                <?php foreach ($allAccounts as $i => $acc): ?>
                <button type="button"
                        class="funding-tab <?php echo $i === 0 ? 'active' : ''; ?>"
                        data-funding-tab="<?php echo e($fundingPrefix); ?>"
                        data-bank-index="<?php echo (int) $i; ?>">
                    <?php echo e($acc['bank_name']); ?>
                </button>
                <?php endforeach; ?>
            </div>
            <?php endif; ?>

            <?php foreach ($allAccounts as $i => $acc): ?>
            <div class="funding-account <?php echo $i !== 0 ? 'hidden' : ''; ?>"
                 id="<?php echo e($fundingPrefix); ?>-bank-<?php echo (int) $i; ?>"
                 data-funding-panel="<?php echo e($fundingPrefix); ?>">
                <div class="funding-row">
                    <span>Bank</span>
                    <strong><?php echo e($acc['bank_name']); ?></strong>
                </div>
                <div class="funding-row">
                    <span>Account No.</span>
                    <div class="funding-copy-group">
                        <strong class="acct-num"><?php echo e($acc['account_number']); ?></strong>
                        <button type="button" class="copy-btn funding-copy-btn" data-copy="<?php echo e($acc['account_number']); ?>">Copy</button>
                    </div>
                </div>
                <?php if (!empty($acc['account_name'])): ?>
                <div class="funding-row">
                    <span>Account Name</span>
                    <strong><?php echo e($acc['account_name']); ?></strong>
                </div>
                <?php endif; ?>
            </div>
            <?php endforeach; ?>

            <?php if (!$isCompact): ?>
            <p class="funding-footnote">₦50 stamp duty may apply · Funds reflect within minutes</p>
            <?php endif; ?>
        </div>

        <?php elseif ($showVaPending): ?>
        <div class="funding-state funding-state--pending">
            <p class="funding-state__title">Setting up your account</p>
            <p class="funding-state__text">Your PalmPay / Opay funding details are being created. This usually takes a few seconds.</p>
            <a href="<?php echo e(url($_SERVER['REQUEST_URI'] ?? 'user/wallet.php')); ?>" class="funding-state__link">Refresh page</a>
        </div>

        <?php elseif ($showKycPending): ?>
        <div class="funding-state funding-state--pending">
            <p class="funding-state__title">Identity verified</p>
            <p class="funding-state__text">Your ID is on file. Bank details will appear once the payment gateway is activated.</p>
        </div>

        <?php elseif ($showVaFailed): ?>
        <div class="funding-state funding-state--error">
            <p class="funding-state__title">Funding account pending</p>
            <p class="funding-state__text">Your bank account could not be issued yet. We will retry automatically.</p>
            <?php if (!empty($virtualAccount['message'])): ?>
            <p class="funding-state__meta"><?php echo e((string) $virtualAccount['message']); ?></p>
            <?php endif; ?>
            <a href="<?php echo e(url('user/wallet.php')); ?>" class="funding-state__link">Retry on Wallet page</a>
        </div>

        <?php elseif ($noGateway): ?>
        <div class="funding-state funding-state--muted">
            <p class="funding-state__title">Funding coming soon</p>
            <p class="funding-state__text">Wallet funding will be available once a payment gateway is activated.</p>
        </div>

        <?php else: ?>
        <div class="funding-state funding-state--error">
            <p class="funding-state__title">Account unavailable</p>
            <p class="funding-state__text">We could not load your funding details. Please try again later.</p>
            <?php if (!empty($virtualAccount['message'])): ?>
            <p class="funding-state__meta"><?php echo e((string) $virtualAccount['message']); ?></p>
            <?php endif; ?>
            <?php if (empty($currentUser['has_kyc'])): ?>
            <a href="<?php echo e(url('user/wallet.php')); ?>" class="funding-state__link">Complete verification on Wallet</a>
            <?php endif; ?>
        </div>
        <?php endif; ?>
    </div>
</div>
