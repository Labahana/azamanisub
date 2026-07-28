<?php
// Initialize session and load dependencies
require_once '../config/config.php';
require_once '../config/constants.php';
require_once '../config/autoload.php';
require_once '../includes/helpers.php';

$message = '';
$message_type = '';
$validToken = false;
$token = $_GET['token'] ?? $_POST['token'] ?? '';

if (empty($token)) {
    redirect('auth/forgot-password.php');
    exit;
}

$pdo = Database::getInstance()->getConnection();

// Validate token
$stmt = $pdo->prepare("SELECT id, first_name, email, reset_expires FROM users WHERE reset_token = ?");
$stmt->execute([$token]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$user) {
    $message = 'Invalid or expired reset link. Please request a new one.';
    $message_type = 'error';
} elseif (strtotime($user['reset_expires']) < time()) {
    $message = 'This reset link has expired. Please request a new one.';
    $message_type = 'error';
    // Clear expired token
    $stmt = $pdo->prepare("UPDATE users SET reset_token = NULL, reset_expires = NULL WHERE id = ?");
    $stmt->execute([$user['id']]);
} else {
    $validToken = true;
}

// Handle password reset form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $validToken) {
    if (!Security::validateCsrfToken()) {
        $message = 'Invalid security token.';
        $message_type = 'error';
    } else {
        $password = $_POST['password'] ?? '';
        $confirmPassword = $_POST['confirm_password'] ?? '';
        
        if (strlen($password) < 8) {
            $message = 'Password must be at least 8 characters long.';
            $message_type = 'error';
        } elseif ($password !== $confirmPassword) {
            $message = 'Passwords do not match.';
            $message_type = 'error';
        } else {
            // Update password
            $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $pdo->prepare("UPDATE users SET password = ?, reset_token = NULL, reset_expires = NULL WHERE id = ?");
            $result = $stmt->execute([$hashedPassword, $user['id']]);
            
            if ($result) {
                // Set flash message and redirect to login
                $_SESSION['flash_message'] = 'Your password has been reset successfully! You can now log in.';
                $_SESSION['flash_type'] = 'success';
                redirect('auth/login.php');
                exit;
            } else {
                $message = 'An error occurred. Please try again.';
                $message_type = 'error';
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reset Password - <?php echo e(SITE_NAME); ?></title>
    <link rel="stylesheet" href="<?php echo e(url('assets/css/auth.css')); ?>">
    <style>
        .password-requirements {
            font-size: 0.85rem;
            color: #6b7280;
            margin-top: 5px;
        }
        .strength-meter {
            height: 4px;
            background: #e5e7eb;
            border-radius: 2px;
            margin-top: 8px;
            overflow: hidden;
        }
        .strength-meter .bar {
            height: 100%;
            width: 0;
            transition: all 0.3s;
        }
    </style>
    <link rel="icon" type="image/jpeg" href="<?php echo e(url('assets/images/logo.jpg')); ?>">
</head>
<body>
    <div class="auth-container">
        <div class="auth-box">
            <div style="text-align: center; font-size: 48px; margin-bottom: 20px;">🔑</div>
            <h2>Create New Password</h2>
            
            <?php if ($message): ?>
                <div class="message <?php echo e($message_type); ?>"><?php echo e($message); ?></div>
            <?php endif; ?>
            
            <?php if ($validToken): ?>
                <p>Enter your new password below for <strong><?php echo e($user['email']); ?></strong></p>
                
                <form action="reset-password.php" method="POST">
                    <?php Security::getCsrfInput(); ?>
                    <input type="hidden" name="token" value="<?php echo e($token); ?>">
                    
                    <div class="form-group">
                        <label for="password">New Password</label>
                        <input type="password" id="password" name="password" required minlength="8" placeholder="Min. 8 characters">
                        <div class="strength-meter"><div class="bar" id="strengthBar"></div></div>
                        <p class="password-requirements">Use at least 8 characters with letters and numbers</p>
                    </div>
                    
                    <div class="form-group">
                        <label for="confirm_password">Confirm New Password</label>
                        <input type="password" id="confirm_password" name="confirm_password" required>
                    </div>
                    
                    <div class="form-group">
                        <button type="submit" class="btn-submit">Reset Password</button>
                    </div>
                </form>
            <?php else: ?>
                <div class="switch-auth" style="margin-top: 20px;">
                    <a href="forgot-password.php" class="btn-submit" style="display: block; text-align: center; text-decoration: none;">Request New Reset Link</a>
                </div>
            <?php endif; ?>
            
            <div class="switch-auth">
                <p><a href="login.php">← Back to Login</a></p>
            </div>
        </div>
    </div>
    
    <script>
        // Password strength meter
        const passwordInput = document.getElementById('password');
        const strengthBar = document.getElementById('strengthBar');
        
        if (passwordInput) {
            passwordInput.addEventListener('input', function() {
                const val = this.value;
                let strength = 0;
                
                if (val.length >= 8) strength += 25;
                if (val.match(/[a-z]/)) strength += 25;
                if (val.match(/[A-Z]/)) strength += 25;
                if (val.match(/[0-9]/)) strength += 15;
                if (val.match(/[^a-zA-Z0-9]/)) strength += 10;
                
                strengthBar.style.width = strength + '%';
                
                if (strength < 30) {
                    strengthBar.style.background = '#dc2626';
                } else if (strength < 60) {
                    strengthBar.style.background = '#f59e0b';
                } else if (strength < 80) {
                    strengthBar.style.background = '#10b981';
                } else {
                    strengthBar.style.background = '#059669';
                }
            });
        }
    </script>
</body>
</html>
