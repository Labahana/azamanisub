<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/config/autoload.php';

Security::initSession();
Auth::requireUser();

$user = Auth::user();
if (!$user) {
    redirect(url('auth/login.php'));
}

$activeNav        = 'profile';
$profileActiveKey = 'password';
$pageTitle        = 'Password';

require __DIR__ . '/includes/header.php';
?>
<div class="settings-hub max-w-lg mx-auto">
    <?php require __DIR__ . '/includes/profile-back.php'; ?>
    <div class="glass-card p-5 sm:p-6">
        <p class="text-sm text-slate-500 mb-4">Use a strong password with at least 8 characters.</p>
        <form data-ajax-form action="<?= url('ajax/update-password.php') ?>" method="post" class="space-y-4"
              data-confirm-title="Change Password"
              data-confirm-message="Are you sure you want to change your account password?">
            <?= Security::csrfField() ?>
            <div>
                <label class="block text-sm font-medium text-slate-500 mb-1">Current password</label>
                <input type="password" name="current_password" required class="input-field" autocomplete="current-password">
            </div>
            <div class="grid sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-sm font-medium text-slate-500 mb-1">New password</label>
                    <input type="password" name="new_password" required minlength="8" class="input-field" autocomplete="new-password">
                </div>
                <div>
                    <label class="block text-sm font-medium text-slate-500 mb-1">Confirm new password</label>
                    <input type="password" name="new_password_confirm" required minlength="8" class="input-field" autocomplete="new-password">
                </div>
            </div>
            <button type="submit" class="btn-primary">Update Password</button>
        </form>
    </div>
</div>
<?php require __DIR__ . '/includes/footer.php';
