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
$profileActiveKey = 'personal';
$pageTitle        = 'Personal information';

require __DIR__ . '/includes/header.php';
?>
<div class="settings-hub max-w-lg mx-auto">
    <?php require __DIR__ . '/includes/profile-back.php'; ?>
    <div class="glass-card p-5 sm:p-6">
        <form data-ajax-form action="<?= url('ajax/update-profile.php') ?>" method="post" data-reload class="space-y-4"
              data-confirm-title="Save Profile"
              data-confirm-message="Save changes to your personal information?"
              data-confirm-details="first_name,last_name,phone">
            <?= Security::csrfField() ?>
            <div class="grid sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-sm font-medium text-slate-500 mb-1">First name</label>
                    <input name="first_name" required class="input-field" value="<?= e($user['first_name']) ?>">
                </div>
                <div>
                    <label class="block text-sm font-medium text-slate-500 mb-1">Last name</label>
                    <input name="last_name" required class="input-field" value="<?= e($user['last_name']) ?>">
                </div>
            </div>
            <div>
                <label class="block text-sm font-medium text-slate-500 mb-1">Phone number</label>
                <input name="phone" class="input-field" placeholder="08012345678" value="<?= e($user['phone'] ?? '') ?>">
            </div>
            <div>
                <label class="block text-sm font-medium text-slate-500 mb-1">Email address</label>
                <input type="email" disabled class="input-field opacity-70 cursor-not-allowed" value="<?= e($user['email']) ?>">
                <p class="text-xs text-slate-400 mt-1">Email cannot be changed. Contact support if needed.</p>
            </div>
            <button type="submit" class="btn-primary">Save Changes</button>
        </form>
    </div>
</div>
<?php require __DIR__ . '/includes/footer.php';
