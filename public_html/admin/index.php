<?php
// Admin Login Page
// For simplicity, we'll use a hardcoded admin user for now.
// In a real application, you would have an 'admins' table or a role-based system in the 'users' table.

// Initialize session and load dependencies
require_once '../config/config.php';
require_once '../config/constants.php';
require_once '../config/autoload.php';
require_once '../includes/helpers.php';


$message = '';

if (Auth::isLoggedIn() && isset($_SESSION['is_admin']) && $_SESSION['is_admin'] === true) {
    redirect('admin/dashboard/');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!Security::validateCsrfToken()) {
        $message = 'Invalid or missing security token.';
    } else {
        $email = $_POST['email'] ?? '';
        $password = $_POST['password'] ?? '';
        
        $auth = new Auth();
        
        // Use the new dedicated admin login method
        $loginResult = $auth->loginAdmin($email, $password);

        if ($loginResult['success']) {
            redirect('admin/dashboard/');
        } else {
            $message = $loginResult['message'];
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Login - <?php echo e(SITE_NAME); ?></title>
    <link rel="stylesheet" href="<?php echo e(url('assets/css/auth.css')); ?>">
    <link rel="icon" type="image/jpeg" href="<?php echo e(url('assets/images/logo.jpg')); ?>">
</head>
<body>
    <div class="auth-container">
        <div class="auth-box">
            <h2>Admin Panel Login</h2>
            
            <?php if ($message): ?>
                <div class="message error"><?php echo e($message); ?></div>
            <?php endif; ?>

            <form action="index.php" method="POST">
                <?php Security::getCsrfInput(); ?>
                <div class="form-group">
                    <label for="email">Email</label>
                    <input type="email" id="email" name="email" required>
                </div>
                <div class="form-group">
                    <label for="password">Password</label>
                    <input type="password" id="password" name="password" required>
                </div>
                <div class="form-group">
                    <button type="submit" class="btn-submit">Login</button>
                </div>
            </form>
        </div>
    </div>
</body>
</html>
