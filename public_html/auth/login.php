<?php
// Initialize session and load dependencies
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once '../config/config.php';
require_once '../config/constants.php';
require_once '../config/autoload.php';
require_once '../includes/helpers.php';

$auth = new Auth();
$message = '';
$message_type = '';

// Redirect if already logged in
if ($auth->isLoggedIn()) {
    redirect('user/');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!Security::validateCsrfToken()) {
        $message = 'Invalid or missing security token.';
        $message_type = 'error';
    } else {
        $phone = $_POST['phone'] ?? '';
        $password = $_POST['password'] ?? '';

        $loginResult = $auth->login($phone, $password);

        if ($loginResult['success']) {
            // Login successful
            // Login successful
            // STRICT SEPARATION: Prevent admins from logging in here
            if (Auth::isAdmin()) {
                $auth->logout();
                $message = 'Administrators must use the dedicated Admin Portal.';
                $message_type = 'error';
            } else {
                redirect('user/');
            }
        } else {
            // Login failed, display the message from the Auth class
            $message = $loginResult['message'];
            $message_type = 'error';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - <?php echo e(SITE_NAME); ?></title>
    <link rel="stylesheet" href="<?php echo e(url('assets/css/auth.css')); ?>">
    <link rel="icon" type="image/jpeg" href="<?php echo e(url('assets/images/logo.jpg')); ?>">
</head>
<body>
    <div class="auth-container">
        <div class="auth-box">
            <h2>Welcome Back!</h2>
            <p>Login to your account to continue.</p>

            <?php if ($message): ?>
                <div class="message <?php echo e($message_type); ?>"><?php echo e($message); ?></div>
            <?php endif; ?>

            <form action="login.php" method="POST">
                <?php Security::getCsrfInput(); ?>
                <div class="form-group">
                    <label for="phone">Phone Number</label>
                    <input type="tel" id="phone" name="phone" required placeholder="08012345678">
                </div>
                <div class="form-group">
                    <label for="password">Password</label>
                    <input type="password" id="password" name="password" required placeholder="Your Password">
                </div>
                <div class="form-options">
                    <label class="remember-me">
                        <input type="checkbox" name="remember"> Remember Me
                    </label>
                    <a href="forgot-password.php" class="forgot-password">Forgot Password?</a>
                </div>
                <div class="form-group">
                    <button type="submit" class="btn-submit">Login</button>
                </div>
            </form>
            <div class="switch-auth">
                <p>Don't have an account? <a href="register.php">Sign up now</a></p>
            </div>
        </div>
    </div>
</body>
</html>
