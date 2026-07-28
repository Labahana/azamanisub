<?php
/**
 * Authentication Class
 *
 * Handles user registration, login, logout, and other auth-related functions.
 */

// Prevent direct script access
defined('APP_RUNNING') or die('Direct access forbidden');

class Auth {
    private $pdo;

    public function __construct() {
        $this->pdo = Database::getInstance()->getConnection();
    }

    /**
     * Register a new user.
     *
     * @param array $data User registration data.
     * @return array Result of the registration attempt.
     */
    public function register(array $data) {
        // Basic validation
        if (empty($data['phone']) || empty($data['password'])) {
            return ['success' => false, 'message' => 'Phone number and password are required.'];
        }

        // Check if phone number already exists
        if ($this->findUserByPhone($data['phone'])) {
            return ['success' => false, 'message' => 'Phone number is already registered.'];
        }

        // Hash password and PIN
        $hashedPassword = password_hash($data['password'], PASSWORD_BCRYPT);
        $hashedPin = password_hash($data['transaction_pin'], PASSWORD_BCRYPT);

        $email = isset($data['email']) ? trim((string) $data['email']) : '';
        $email = $email !== '' ? $email : null;

        // Use phone number as referral code — easy to remember and share
        $referralCode = $data['phone'];

        try {
            $stmt = $this->pdo->prepare(
                "INSERT INTO users (first_name, last_name, phone, email, password, transaction_pin, referral_code) 
                 VALUES (:first_name, :last_name, :phone, :email, :password, :transaction_pin, :referral_code)"
            );

            $stmt->execute([
                ':first_name' => $data['first_name'],
                ':last_name' => $data['last_name'],
                ':phone' => $data['phone'],
                ':email' => $email,
                ':password' => $hashedPassword,
                ':transaction_pin' => $hashedPin,
                ':referral_code' => $referralCode,
            ]);

            $userId = $this->pdo->lastInsertId();

            // NOTE: Welcome email is sent by register.php after this method returns.
            // Handle referral bonus if referral code provided
            $referralBonus = 0;
            $referrerBonus = 0;
            if (!empty($data['referral_code'])) {
                $referral = new Referral();
                $refResult = $referral->processRegistration($userId, $data['referral_code']);
                if ($refResult['success']) {
                    $referralBonus = $refResult['referee_bonus'] ?? 0;
                    $referrerBonus = $refResult['referrer_bonus'] ?? 0;
                }
            }

            // Auto-provision PaymentPoint / Payvessel virtual account (KYC optional for PaymentPoint).
            try {
                (new Wallet())->provisionVirtualAccount((int) $userId);
            } catch (Throwable $e) {
                error_log('Register VA provision failed for user ' . $userId . ': ' . $e->getMessage());
            }

            return [
                'success' => true,
                'message' => 'Registration successful.',
                'user_id' => $userId,
                'referral_bonus' => $referralBonus,
                'referrer_bonus' => $referrerBonus,
            ];
        } catch (PDOException $e) {
            // In production, log the error message instead of displaying it.
            return ['success' => false, 'message' => 'Database error: ' . $e->getMessage()];
        }
    }

    /**
     * Attempt to log a user in.
     *
     * @param string $phone User's phone number.
     * @param string $password User's password.
     * @return bool True on successful login, false otherwise.
     */
    public function login($phone, $password) {
        $user = $this->findUserByPhone($phone);

        if ($user) {
            // Check if account is locked from login attempts
            if ($user['login_locked_until'] && strtotime($user['login_locked_until']) > time()) {
                $remaining = strtotime($user['login_locked_until']) - time();
                // This message should be passed back to the controller
                return ['success' => false, 'message' => 'Too many failed login attempts. Please try again in ' . ceil($remaining/60) . ' minutes.'];
            }

            if (password_verify($password, $user['password'])) {
                // Password is correct, reset login attempts
                $this->clearLoginAttempts($user['id']);

                // Start the session
                session_regenerate_id(true);
                
                // Clear any lingering admin session data
                unset($_SESSION['admin_id']);
                unset($_SESSION['is_admin']);

                $_SESSION['user_id'] = $user['id'];
                $_SESSION['user_phone'] = $user['phone'];
                $_SESSION['last_login'] = time();

                $this->updateLastLogin($user['id']);
                
                // Send login alert email (if template is enabled)
                if (!empty($user['email'])) {
                    try {
                        $mailer = new Mailer();
                        if ($mailer->isEnabled()) {
                            $ip = $_SERVER['REMOTE_ADDR'] ?? 'Unknown';
                            $device = $_SERVER['HTTP_USER_AGENT'] ?? 'Unknown Device';
                            $mailer->sendLoginAlert($user['email'], $user['first_name'], $ip, $device);
                        }
                    } catch (Exception $e) {
                        error_log("Login alert email failed: " . $e->getMessage());
                    }
                }
                
                return ['success' => true];
            }
        }
        
        // If we reach here, login failed.
        if ($user) {
            return $this->handleFailedLoginAttempt($user['id']);
        }

        // Generic message if user not found to prevent user enumeration
        return ['success' => false, 'message' => 'Invalid phone number or password.'];
    }

    public function handleFailedLoginAttempt($userId) {
        $sql = "UPDATE users SET login_attempts = login_attempts + 1 WHERE id = ?";
        $this->pdo->prepare($sql)->execute([$userId]);

        $stmt = $this->pdo->prepare("SELECT login_attempts FROM users WHERE id = ?");
        $stmt->execute([$userId]);
        $attempts = $stmt->fetchColumn();

        if ($attempts >= 5) {
            $lockTime = date('Y-m-d H:i:s', time() + (15 * 60)); // Lock for 15 minutes
            $lockSql = "UPDATE users SET login_locked_until = ? WHERE id = ?";
            $this->pdo->prepare($lockSql)->execute([$lockTime, $userId]);
            return ['success' => false, 'message' => 'Too many failed login attempts. Your account is locked for 15 minutes.'];
        }

        return ['success' => false, 'message' => 'Invalid phone number or password.'];
    }

    public function clearLoginAttempts($userId) {
        $sql = "UPDATE users SET login_attempts = 0, login_locked_until = NULL WHERE id = ?";
        $this->pdo->prepare($sql)->execute([$userId]);
    }
    
    /**
     * Check if a user is logged in.
     *
     * @return bool
     */
    public static function isLoggedIn() {
        if (!isset($_SESSION['user_id'])) {
            return false;
        }

        static $activeCheck = null;
        if ($activeCheck !== null) {
            return $activeCheck;
        }

        try {
            $pdo = Database::getInstance()->getConnection();
            $stmt = $pdo->prepare("SELECT status FROM users WHERE id = ? LIMIT 1");
            $stmt->execute([(int) $_SESSION['user_id']]);
            $status = $stmt->fetchColumn();
            if ($status !== 'active') {
                unset($_SESSION['user_id'], $_SESSION['user_phone'], $_SESSION['last_login']);
                $activeCheck = false;
                return false;
            }
            $activeCheck = true;
            return true;
        } catch (Throwable $e) {
            error_log('Auth::isLoggedIn status check failed: ' . $e->getMessage());
            $activeCheck = false;
            return false;
        }
    }


    
    /**
     * Log the user out.
     */
    public function logout() {
        session_unset();
        session_destroy();
        // Ensure to start a new session for subsequent page loads if needed
        session_start();
    }


    /**
     * Find a user by their phone number.
     *
     * @param string $phone The phone number to search for.
     * @return mixed The user data as an array, or false if not found.
     */
    public function findUserByPhone($phone) {
        $stmt = $this->pdo->prepare("SELECT * FROM users WHERE phone = :phone");
        $stmt->execute([':phone' => $phone]);
        return $stmt->fetch();
    }

    /**
     * Find a user by their email address.
     *
     * @param string $email The email to search for.
     * @return mixed The user data as an array, or false if not found.
     */
    public function findUserByEmail($email) {
        if (empty($email)) {
            return false;
        }
        $stmt = $this->pdo->prepare("SELECT * FROM users WHERE email = :email");
        $stmt->execute([':email' => $email]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    /**
     * Handles the logic for a failed PIN attempt.
     * Increments the attempt counter and locks the account if the threshold is reached.
     *
     * @param int $userId
     * @return array
     */
    public function handleFailedPinAttempt($userId) {
        try {
            $this->pdo->beginTransaction();
            
            $stmt = $this->pdo->prepare("SELECT pin_attempts FROM users WHERE id = ?");
            $stmt->execute([$userId]);
            $attempts = $stmt->fetchColumn();

            $newAttempts = $attempts + 1;
            $lockTime = null;
            $message = "Invalid PIN. Please try again.";

            if ($newAttempts >= 3) {
                $lockTime = date('Y-m-d H:i:s', time() + (15 * 60)); // Lock for 15 minutes
                $updateSql = "UPDATE users SET pin_attempts = ?, pin_locked_until = ? WHERE id = ?";
                $this->pdo->prepare($updateSql)->execute([$newAttempts, $lockTime, $userId]);
                $message = "Too many failed PIN attempts. Your account is locked for 15 minutes.";
            } else {
                $updateSql = "UPDATE users SET pin_attempts = ? WHERE id = ?";
                $this->pdo->prepare($updateSql)->execute([$newAttempts, $userId]);
                $message = "Invalid PIN. You have " . (3 - $newAttempts) . " attempt(s) remaining.";
            }
            
            $this->pdo->commit();
            return ['success' => false, 'message' => $message];

        } catch (PDOException $e) {
            $this->pdo->rollBack();
            return ['success' => false, 'message' => 'An error occurred while handling your request.'];
        }
    }

    /**
     * Resets the failed PIN attempt counter for a user.
     *
     * @param int $userId
     */
    public function clearPinAttempts($userId) {
        try {
            $sql = "UPDATE users SET pin_attempts = 0, pin_locked_until = NULL WHERE id = ?";
            $this->pdo->prepare($sql)->execute([$userId]);
        } catch (PDOException $e) {
            // Log this error but don't fail the main transaction
            error_log("Failed to clear PIN attempts for user {$userId}: " . $e->getMessage());
        }
    }
    
    /**
     * Get the currently logged-in user's data.
     *
     * @return mixed User data array or null if not logged in.
     */
    public function user() {
        if ($this->isLoggedIn()) {
            $stmt = $this->pdo->prepare("SELECT * FROM users WHERE id = :id");
            $stmt->execute([':id' => $_SESSION['user_id']]);
            return $stmt->fetch();
        }
        return null;
    }


    /**
     * Attempt to log an ADMIN in.
     */
    public function loginAdmin($email, $password) {
        $stmt = $this->pdo->prepare("SELECT * FROM admins WHERE email = :email");
        $stmt->execute([':email' => $email]);
        $admin = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($admin && password_verify($password, $admin['password'])) {
            session_regenerate_id(true);
            $_SESSION['admin_id'] = $admin['id'];
            $_SESSION['is_admin'] = true; // Kept for compatibility but now linked to admin_id
            return ['success' => true];
        }

        return ['success' => false, 'message' => 'Invalid email or password.'];
    }

    /**
     * Check if the logged-in user is an admin.
     */
    public static function isAdmin() {
        return isset($_SESSION['admin_id']);
    }

    /**
     * Get current admin data.
     */
    public function admin() {
        if (self::isAdmin()) {
            $stmt = $this->pdo->prepare("SELECT * FROM admins WHERE id = :id");
            $stmt->execute([':id' => $_SESSION['admin_id']]);
            return $stmt->fetch(PDO::FETCH_ASSOC);
        }
        return null;
    }

    // Previous user-related methods remain...
    
    private function updateLastLogin($userId) {
        try {
            $stmt = $this->pdo->prepare(
                "UPDATE users SET last_login = NOW() WHERE id = :id"
            );
            $stmt->execute([
                ':id' => $userId
            ]);
        } catch (PDOException $e) {
            // Log this error, but don't block login.
        }
    }
}
