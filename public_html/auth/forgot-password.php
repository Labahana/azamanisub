<?php
// Initialize session and load dependencies
require_once '../config/config.php';
require_once '../config/constants.php';
require_once '../config/autoload.php';
require_once '../includes/helpers.php';

$message = '';
$message_type = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!Security::validateCsrfToken()) {
        $message = 'Invalid security token.';
        $message_type = 'error';
    } else {
        $email = filter_input(INPUT_POST, 'email', FILTER_SANITIZE_EMAIL);
        
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $message = 'Please enter a valid email address.';
            $message_type = 'error';
        } else {
            $pdo = Database::getInstance()->getConnection();
            
            // Check if user exists with this email
            $stmt = $pdo->prepare("SELECT id, first_name, email FROM users WHERE email = ?");
            $stmt->execute([$email]);
            $user = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if ($user) {
                // Generate secure token (64 characters)
                $token = bin2hex(random_bytes(32));
                $expires = date('Y-m-d H:i:s', strtotime('+1 hour'));
                
                // Save token to database
                $stmt = $pdo->prepare("UPDATE users SET reset_token = ?, reset_expires = ? WHERE id = ?");
                $stmt->execute([$token, $expires, $user['id']]);
                
                // Check if password reset email template is active
                $mailer = new Mailer();
                $resetTemplate = $mailer->getTemplate('password_reset');
                
                if ($mailer->isEnabled() && $resetTemplate) {
                    // Send password reset email
                    $resetUrl = SITE_URL . '/auth/reset-password.php?token=' . $token;
                    $result = $mailer->sendPasswordReset($user['email'], $user['first_name'], $resetUrl);
                    
                    if (!$result['success']) {
                        error_log("Password reset email failed for {$email}: " . $result['message']);
                    }
                }
            }
            
            // Always show success message (security: don't reveal if email exists)
            $message = "If an account with that email exists, a password reset link has been sent.";
            $message_type = 'success';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Forgot Password - <?php echo e(SITE_NAME); ?></title>
    <link rel="stylesheet" href="<?php echo e(url('assets/css/auth.css')); ?>">
    <link rel="icon" type="image/jpeg" href="<?php echo e(url('assets/images/logo.jpg')); ?>">
</head>
<body>
    <div class="auth-container">
        <div class="auth-box">
            <div style="text-align: center; font-size: 48px; margin-bottom: 20px;">🔒</div>
            <h2>Reset Your Password</h2>
            <p>Enter your email address and we'll send you a link to reset your password.</p>

            <?php if ($message): ?>
                <div class="message <?php echo e($message_type); ?>"><?php echo e($message); ?></div>
            <?php endif; ?>

            <form action="forgot-password.php" method="POST">
                <?php Security::getCsrfInput(); ?>
                <div class="form-group">
                    <label for="email">Email Address</label>
                    <input type="email" id="email" name="email" required placeholder="you@example.com">
                </div>
                <div class="form-group">
                    <button type="submit" class="btn-submit">Send Reset Link</button>
                </div>
            </form>
            <div class="switch-auth">
                <p>Remember your password? <a href="login.php">Log in</a></p>
            </div>
        </div>
    </div>
</body>
</html>
