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

$pdo = Database::getInstance()->getConnection();
// States fetching logic removed



if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!Security::validateCsrfToken()) {
        $message = 'Invalid or missing security token.';
        $message_type = 'error';
    } else {
        // Consolidate data from all steps
        $registration_data = [
            'first_name' => $_POST['first_name'] ?? '',
            'last_name' => $_POST['last_name'] ?? '',
            'phone' => $_POST['phone'] ?? '',
            'email' => $_POST['email'] ?? '',
            'password' => $_POST['password'] ?? '',
            'transaction_pin' => $_POST['transaction_pin'] ?? '',
            'referral_code' => trim($_POST['referral_code'] ?? ''),
        ];

        // Basic server-side validation
        if (empty($registration_data['email'])) {
            $message = 'Email address is required.';
            $message_type = 'error';
        } elseif (empty($registration_data['password']) || $_POST['password'] !== $_POST['confirm_password']) {
            $message = 'Passwords do not match or are empty.';
            $message_type = 'error';
        } elseif (empty($registration_data['transaction_pin']) || strlen($registration_data['transaction_pin']) !== 4) {
            $message = 'Transaction PIN must be exactly 4 digits.';
            $message_type = 'error';
        } else {
            $result = $auth->register($registration_data);

            if ($result['success']) {
                // Registration successful
                // Send welcome email if email provided
                $emailProvided = !empty($registration_data['email']);
                if ($emailProvided) {
                    $mailer = new Mailer();
                    if ($mailer->isEnabled()) {
                         $pdo = Database::getInstance()->getConnection();
                         $stmt = $pdo->prepare("UPDATE users SET email_verified = 1 WHERE email = ?");
                         $stmt->execute([$registration_data['email']]);
                         
                         $mailer->sendWelcome($registration_data['email'], $registration_data['first_name']);
                    }
                }
                
                // Log the user in immediately after registration
                $loginResult = $auth->login($registration_data['phone'], $registration_data['password']);
                
                if ($loginResult['success']) {
                    redirect('user/');
                } else {
                    // Should not happen, but just in case
                    redirect('auth/login.php');
                }
            } else {
                $message = $result['message'];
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
    <title>Register - <?php echo e(SITE_NAME); ?></title>
    <link rel="stylesheet" href="<?php echo e(url('assets/css/auth.css')); ?>">
    <link rel="icon" type="image/jpeg" href="<?php echo e(url('assets/images/logo.jpg')); ?>">
</head>
<body>
    <div class="auth-container">
        <div class="auth-box">
            <h2>Create Your Account</h2>
            <p>Join us and enjoy seamless transactions.</p>

            <?php if ($message): ?>
                <div class="message <?php echo e($message_type); ?>"><?php echo e($message); ?></div>
            <?php endif; ?>

            <form id="regForm" action="register.php" method="POST">
                <?php Security::getCsrfInput(); ?>
                <!-- Step 1: Personal Information -->
                <div class="form-step" id="step1">
                    <div class="form-group">
                        <label for="first_name">First Name</label>
                        <input type="text" id="first_name" name="first_name" required placeholder="John">
                    </div>
                    <div class="form-group">
                        <label for="last_name">Last Name</label>
                        <input type="text" id="last_name" name="last_name" required placeholder="Doe">
                    </div>
                    <div class="form-group">
                        <label for="phone">Phone Number</label>
                        <input type="tel" id="phone" name="phone" required placeholder="08012345678">
                    </div>
                    <div class="form-group">
                        <label for="email">Email Address</label>
                        <input type="email" id="email" name="email" required placeholder="you@example.com">
                    </div>
                    <div class="form-group">
                        <button type="button" class="btn-submit" onclick="nextStep(1, 2)">Next</button>
                    </div>
                </div>

                <!-- Step 2: Security Information -->
                <div class="form-step" id="step2" style="display: none;">
                    <div class="form-group">
                        <label for="password">Password</label>
                        <input type="password" id="password" name="password" required placeholder="Min. 8 characters">
                    </div>
                    <div class="form-group">
                        <label for="confirm_password">Confirm Password</label>
                        <input type="password" id="confirm_password" name="confirm_password" required>
                    </div>
                    <div class="form-group">
                        <label for="transaction_pin">4-Digit Transaction PIN</label>
                        <input type="password" id="transaction_pin" name="transaction_pin" required maxlength="4" pattern="\d{4}" placeholder="&#9679;&#9679;&#9679;&#9679;">
                    </div>
                    <div class="form-group referral-group">
                        <label for="referral_code">Referral Code (Optional)</label>
                        <div class="referral-input-wrapper">
                            <input type="text" id="referral_code" name="referral_code" 
                                   maxlength="11" placeholder="e.g. 08012345678"
                                   value="<?php echo isset($_GET['ref']) ? e($_GET['ref']) : ''; ?>">
                            <span id="referral-status" class="referral-status"></span>
                        </div>
                        <div id="referral-message" class="referral-message"></div>
                        <?php 
                        $refereeBonus = floatval(get_setting('referral_bonus_to_referee', 0));
                        if ($refereeBonus > 0): 
                        ?>
                        <p class="referral-info">Use a referral code and get <strong><?php echo format_price($refereeBonus); ?></strong> welcome bonus!</p>
                        <?php endif; ?>
                    </div>
                    <div class="form-group-flex">
                        <button type="button" class="btn-secondary" onclick="prevStep(2, 1)">Back</button>
                        <button type="submit" class="btn-submit">Register</button>
                    </div>
                </div>
            </form>
            <div class="switch-auth">
                <p>Already have an account? <a href="login.php">Log in</a></p>
            </div>
        </div>
    </div>
    <script>
    // Step navigation functions
    function nextStep(current, next) {
        if (validateStep(current)) {
            document.getElementById('step' + current).style.display = 'none';
            document.getElementById('step' + next).style.display = 'block';
        }
    }
    
    function prevStep(current, prev) {
        document.getElementById('step' + current).style.display = 'none';
        document.getElementById('step' + prev).style.display = 'block';
    }
    
    function validateStep(step) {
        let isValid = true;
        const stepEl = document.getElementById('step' + step);
        const requiredFields = stepEl.querySelectorAll('input[required]');
        
        requiredFields.forEach(field => {
            if (!field.value.trim()) {
                isValid = false;
                field.style.borderColor = '#ff4444';
            } else {
                field.style.borderColor = '';
            }
        });
        
        return isValid;
    }
    
    // Normalize phone number for consistent validation
    function normalizePhoneNumber(phone) {
        // Remove all non-digit characters
        phone = phone.replace(/[^0-9]/g, '');
        
        // Handle different formats
        if (phone.length === 13 && phone.startsWith('234')) {
            // Format: 2348012345678 -> 08012345678
            phone = '0' + phone.substring(3);
        } else if (phone.length === 14 && phone.startsWith('234')) {
            // Format with + removed: 2348012345678 -> 08012345678
            phone = '0' + phone.substring(4);
        } else if (phone.length === 10 && phone[0] !== '0') {
            // Format: 8012345678 -> 08012345678
            phone = '0' + phone;
        }
        
        return phone;
    }
    
    // Form validation
    document.getElementById('regForm').addEventListener('submit', function(e) {
        const password = document.getElementById('password').value;
        const confirmPassword = document.getElementById('confirm_password').value;
        const pin = document.getElementById('transaction_pin').value;
        const referralInput = document.getElementById('referral_code');
        
        if (password.length < 6) {
            alert('Password must be at least 6 characters long.');
            e.preventDefault();
            return;
        }
        
        if (password !== confirmPassword) {
            alert('Passwords do not match.');
            e.preventDefault();
            return;
        }
        
        if (!/^\d{4}$/.test(pin)) {
            alert('Transaction PIN must be exactly 4 digits.');
            e.preventDefault();
            return;
        }
        
        // Normalize referral code before submission
        if (referralInput && referralInput.value.trim()) {
            referralInput.value = normalizePhoneNumber(referralInput.value.trim());
        }
    });
    
    // Referral code validation
    document.addEventListener('DOMContentLoaded', function() {
        const referralInput = document.getElementById('referral_code');
        const statusEl = document.getElementById('referral-status');
        const messageEl = document.getElementById('referral-message');
        let validationTimeout;
        
        if (referralInput) {
            // Auto-validate if code is pre-filled from URL
            if (referralInput.value.length === 11) {
                validateReferralCode(referralInput.value);
            }
            
            referralInput.addEventListener('input', function() {
                clearTimeout(validationTimeout);
                const code = this.value.trim().toUpperCase();
                this.value = code;
                
                if (code.length === 0) {
                    statusEl.textContent = '';
                    messageEl.textContent = '';
                    messageEl.className = 'referral-message';
                    return;
                }
                
                if (code.length === 11) {
                    statusEl.textContent = '...';
                    validationTimeout = setTimeout(() => validateReferralCode(code), 500);
                } else {
                    statusEl.textContent = '';
                    messageEl.textContent = '';
                }
            });
        }
        
        function validateReferralCode(code) {
            fetch('<?php echo e(url('ajax/validate-referral.php')); ?>', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: 'referral_code=' + encodeURIComponent(code)
            })
            .then(response => response.json())
            .then(data => {
                if (data.valid) {
                    statusEl.textContent = '&#10004;';
                    statusEl.className = 'referral-status valid';
                    messageEl.textContent = 'Valid code! Referred by: ' + data.referrer_name;
                    messageEl.className = 'referral-message success';
                } else {
                    statusEl.textContent = '&#10008;';
                    statusEl.className = 'referral-status invalid';
                    messageEl.textContent = data.message;
                    messageEl.className = 'referral-message error';
                }
            })
            .catch(error => {
                statusEl.textContent = '';
                messageEl.textContent = '';
            });
        }
    });
    </script>
</body>
</html>
