<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/config/autoload.php';

Security::initSession();
Auth::requireUser();

$user = Auth::user();
if (!$user) {
    redirect(url('auth/login.php'));
}

$pinSet = !empty($user['transaction_pin_set']);

$pdo = Database::getInstance();
$lockStmt = $pdo->prepare('SELECT pin_locked_until FROM users WHERE id = ? LIMIT 1');
$lockStmt->execute([(int) $user['id']]);
$pinLockedUntil = $lockStmt->fetchColumn();
$pinLocked = $pinLockedUntil && strtotime((string) $pinLockedUntil) > time();

$activeNav        = 'profile';
$profileActiveKey = 'pin';
$pageTitle        = 'Transaction PIN';

require __DIR__ . '/includes/header.php';
?>
<div class="settings-hub max-w-lg mx-auto">
    <?php require __DIR__ . '/includes/profile-back.php'; ?>
    <div class="glass-card p-5 sm:p-6">
        <?php if ($pinLocked): ?>
        <div class="mb-4 p-3 rounded-lg bg-amber-50 border border-amber-200 text-sm text-amber-800">
            Your PIN is temporarily locked. Try again after
            <?= e(date('g:i A', strtotime((string) $pinLockedUntil))) ?>.
        </div>
        <?php endif; ?>

        <p class="text-sm text-slate-500 mb-4">
            <?= $pinSet
                ? 'Enter your current PIN, then choose a new 4-digit PIN. Never share your PIN.'
                : 'Set a 4-digit PIN for wallet purchases. Never share your PIN.' ?>
        </p>

        <form data-ajax-form action="<?= url('ajax/update-pin.php') ?>" method="post" data-reload class="space-y-4"
              data-confirm-title="<?= $pinSet ? 'Change Transaction PIN' : 'Set Transaction PIN' ?>"
              data-confirm-message="<?= $pinSet
                ? 'Are you sure you want to change your transaction PIN?'
                : 'Set this as your transaction PIN?' ?>">
            <?= Security::csrfField() ?>

            <?php if ($pinSet): ?>
            <div>
                <label class="block text-sm font-medium text-slate-500 mb-1">Current PIN</label>
                <input type="password" name="current_pin" required minlength="4" maxlength="4"
                       class="input-field pin-input" placeholder="••••" inputmode="numeric" pattern="\d{4}"
                       autocomplete="off" <?= $pinLocked ? 'disabled' : '' ?>>
            </div>
            <?php endif; ?>

            <div class="grid sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-sm font-medium text-slate-500 mb-1"><?= $pinSet ? 'New PIN' : 'PIN' ?></label>
                    <input type="password" name="pin" required minlength="4" maxlength="4"
                           class="input-field pin-input" placeholder="••••" inputmode="numeric" pattern="\d{4}"
                           autocomplete="off" <?= $pinLocked ? 'disabled' : '' ?>>
                </div>
                <div>
                    <label class="block text-sm font-medium text-slate-500 mb-1">Confirm PIN</label>
                    <input type="password" name="pin_confirm" required minlength="4" maxlength="4"
                           class="input-field pin-input" placeholder="••••" inputmode="numeric" pattern="\d{4}"
                           autocomplete="off" <?= $pinLocked ? 'disabled' : '' ?>>
                </div>
            </div>
            <button type="submit" class="btn-primary" <?= $pinLocked ? 'disabled' : '' ?>>
                <?= $pinSet ? 'Change PIN' : 'Set PIN' ?>
            </button>
        </form>
    </div>
</div>
<script>
document.querySelectorAll('.pin-input').forEach((el) => {
  el.addEventListener('input', (e) => {
    e.target.value = e.target.value.replace(/\D/g, '').slice(0, 4);
  });
});
</script>
<?php require __DIR__ . '/includes/footer.php';
