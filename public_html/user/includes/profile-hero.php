<?php

declare(strict_types=1);

/** @var array<string, mixed> $user */
$emailVerified = !empty($user['email_verified_at']);
$pinSet        = !empty($user['transaction_pin_set']);
?>
<div class="profile-hero profile-hero--compact">
    <div class="relative z-10 flex items-center gap-3">
        <div class="profile-hero-avatar profile-hero-avatar--sm">
            <img src="<?= asset('images/profile-avatar.svg') ?>" alt="">
        </div>
        <div class="flex-1 min-w-0">
            <h2 class="text-base font-bold truncate"><?= e($user['first_name'] . ' ' . $user['last_name']) ?></h2>
            <p class="text-indigo-100 text-xs mt-0.5 truncate"><?= e($user['email']) ?></p>
            <div class="flex flex-wrap gap-1.5 mt-2">
                <span class="profile-badge capitalize text-xs"><?= e($user['role'] ?? 'user') ?></span>
                <?php if ($emailVerified): ?>
                <span class="profile-badge text-xs">✓ Verified</span>
                <?php endif; ?>
                <?php if ($pinSet): ?>
                <span class="profile-badge text-xs">🔒 PIN</span>
                <?php endif; ?>
            </div>
        </div>
        <div class="relative z-10 text-right shrink-0">
            <p class="text-indigo-200 text-[10px] uppercase tracking-wider">Wallet</p>
            <p class="text-lg font-bold" data-wallet-balance><?= format_money((float) $user['wallet_balance']) ?></p>
        </div>
    </div>
</div>
