<?php
/**
 * Logged-in account deletion (web) — azamanisub.
 */
$pageTitle = 'Delete Account';
require_once __DIR__ . '/includes/header.php';

$message = '';
$message_type = '';
$userId = (int) ($_SESSION['user_id'] ?? 0);

$pdo = Database::getInstance()->getConnection();
$stmt = $pdo->prepare('SELECT balance, bonus_balance FROM users WHERE id = ? LIMIT 1');
$stmt->execute([$userId]);
$me = $stmt->fetch(PDO::FETCH_ASSOC) ?: [];
$balance = (float) ($me['balance'] ?? 0);
$bonus = (float) ($me['bonus_balance'] ?? 0);
$walletBlocked = ($balance > 0.009 || $bonus > 0.009);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!Security::validateCsrfToken()) {
        $message = 'Invalid security token.';
        $message_type = 'error';
    } elseif (empty($_POST['confirm_delete'])) {
        $message = 'Please confirm that you understand this action is permanent.';
        $message_type = 'error';
    } else {
        $password = (string) ($_POST['password'] ?? '');
        $result = AccountDeletion::deleteWithPassword($userId, $password);
        $message = $result['message'];
        $message_type = $result['success'] ? 'success' : 'error';
        if ($result['success']) {
            $auth = new Auth();
            $auth->logout();
            $_SESSION['flash_message'] = $result['message'];
            $_SESSION['flash_type'] = 'success';
            redirect('auth/login.php');
            exit;
        }
    }
}
?>

<div class="page-header">
    <h1>Delete Account</h1>
    <p>Permanently deactivate your <?php echo e(SITE_NAME); ?> account.</p>
</div>

<?php if ($message): ?>
    <div class="alert alert-<?php echo e($message_type === 'success' ? 'success' : 'danger'); ?>" style="margin-bottom:16px;">
        <?php echo e($message); ?>
    </div>
<?php endif; ?>

<div class="form-container">
    <ul>
        <li>Name, email, phone, and KYC details are anonymized.</li>
        <li>You will no longer be able to sign in on the website or app.</li>
        <li>Transaction records are kept in anonymized form for accounting.</li>
    </ul>

    <?php if ($walletBlocked): ?>
        <p style="color:#b91c1c;font-weight:600;">
            Your wallet must be empty before deletion. Current balance:
            ₦<?php echo e(number_format($balance, 2)); ?>.
        </p>
        <p><a href="<?php echo e(url('user/')); ?>">Back to dashboard</a></p>
    <?php else: ?>
        <form method="POST" action="">
            <?php Security::getCsrfInput(); ?>
            <div class="form-group">
                <label for="password">Confirm with your password</label>
                <input type="password" id="password" name="password" class="form-control" required autocomplete="current-password">
            </div>
            <div class="form-group">
                <label>
                    <input type="checkbox" name="confirm_delete" value="1" required>
                    I understand this permanently deletes my account.
                </label>
            </div>
            <div class="form-group">
                <button type="submit" class="btn-submit" style="background:#b91c1c;">Delete my account</button>
            </div>
        </form>
    <?php endif; ?>

    <p style="margin-top:24px;">
        <a href="<?php echo e(url('user/settings.php')); ?>">Back to Settings</a>
        ·
        <a href="<?php echo e(url('privacy-policy.php')); ?>">Privacy Policy</a>
    </p>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
