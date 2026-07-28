<?php

declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/config/autoload.php';

Security::initSession();
Auth::requireAdmin();

$message = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    Security::requireCsrf();

    $prevNotice = dashboard_notification();
    $noticeBody = trim(strip_tags((string) ($_POST['dash_notice_body'] ?? '')));
    if (mb_strlen($noticeBody) > 2000) {
        $noticeBody = mb_substr($noticeBody, 0, 2000);
    }
    $noticeEnabled = isset($_POST['dash_notice_enabled']);
    $noticeSubject = Security::sanitizeString($_POST['dash_notice_subject'] ?? 'Notifications', 120);
    $noticeRevision = $prevNotice['revision'];
    if (
        $prevNotice['enabled'] !== $noticeEnabled
        || $prevNotice['subject'] !== $noticeSubject
        || $prevNotice['body'] !== $noticeBody
    ) {
        $noticeRevision = time();
    }

    save_setting('dashboard_notification', [
        'enabled'  => $noticeEnabled,
        'subject'  => $noticeSubject,
        'body'     => $noticeBody,
        'revision' => $noticeRevision,
    ]);

    $message = 'Dashboard notification saved.';
}

$dashNotice = dashboard_notification();

$activeNav         = 'settings';
$settingsActiveKey = 'notification';
$pageTitle         = 'Dashboard notification';

require dirname(__DIR__) . '/includes/header.php';
?>
<div class="settings-hub max-w-lg">
    <?php require dirname(__DIR__) . '/includes/settings-back.php'; ?>
    <?php if ($message): ?><p class="text-green-600 text-sm mb-4"><?= e($message) ?></p><?php endif; ?>
    <div class="glass-card p-6">
        <p class="text-sm text-slate-500 mb-4">Popup shown when users open the dashboard. Dismissed notices reappear after you change and save this message.</p>
        <form method="post" class="space-y-4">
            <?= Security::csrfField() ?>
            <label class="flex items-center gap-2 text-sm text-slate-700">
                <input type="checkbox" name="dash_notice_enabled" <?= $dashNotice['enabled'] ? 'checked' : '' ?>>
                Show on user dashboard
            </label>
            <div>
                <label class="text-sm text-slate-500 font-medium">Subject</label>
                <input type="text" name="dash_notice_subject" class="input-field mt-1" maxlength="120"
                       value="<?= e($dashNotice['subject']) ?>" placeholder="Notifications">
            </div>
            <div>
                <label class="text-sm text-slate-500 font-medium">Message body</label>
                <textarea name="dash_notice_body" class="input-field mt-1 min-h-[140px] resize-y" maxlength="2000"
                          placeholder="Welcome message or announcement…"><?= e($dashNotice['body']) ?></textarea>
            </div>
            <button class="btn-primary">Save</button>
        </form>
    </div>
</div>
<?php require dirname(__DIR__) . '/includes/footer.php';
