<?php
/**
 * Referral Class
 *
 * Handles all referral system functionality including signup bonuses,
 * purchase commissions, and referral tracking.
 */

// Prevent direct script access
defined('APP_RUNNING') or die('Direct access forbidden');

class Referral {
    private $pdo;
    private $settings;
    
    public function __construct() {
        $this->pdo = Database::getInstance()->getConnection();
        $this->loadSettings();
    }
    
    /**
     * Load referral system settings
     */
    private function loadSettings() {
        $this->settings = [
            'enabled' => $this->getSetting('referral_enabled', '1'),
            'signup_bonus' => (float) $this->getSetting('referral_signup_bonus', '50'),
            'bonus_to_referee' => (float) $this->getSetting('referral_bonus_to_referee', '0'),
            'first_purchase_bonus' => (float) $this->getSetting('referral_first_purchase_bonus', '0'),
            'purchase_commission' => (float) $this->getSetting('referral_purchase_commission', '1'),
            'minimum_purchase' => (float) $this->getSetting('referral_minimum_purchase', '100'),
        ];
    }

    /**
     * Public settings for user/app UI (from admin referral-settings).
     */
    public function getPublicSettings() {
        return [
            'enabled' => $this->isEnabled(),
            'signup_bonus' => $this->settings['signup_bonus'],
            'bonus_to_referee' => $this->settings['bonus_to_referee'],
            'first_purchase_bonus' => $this->settings['first_purchase_bonus'],
            'purchase_commission' => $this->settings['purchase_commission'],
            'minimum_purchase' => $this->settings['minimum_purchase'],
        ];
    }
    
    /**
     * Get a setting value from database
     */
    private function getSetting($name, $default = '') {
        try {
            $stmt = $this->pdo->prepare("SELECT value FROM settings WHERE name = ?");
            $stmt->execute([$name]);
            $result = $stmt->fetchColumn();
            return $result !== false ? $result : $default;
        } catch (PDOException $e) {
            return $default;
        }
    }
    
    /**
     * Check if referral system is enabled
     */
    public function isEnabled() {
        return $this->settings['enabled'] === '1';
    }
    
    /**
     * Normalize phone number for consistent comparison
     * 
     * @param string $phone Phone number to normalize
     * @return string Normalized phone number
     */
    private function normalizePhoneNumber($phone) {
        // Remove all non-digit characters
        $phone = preg_replace('/[^0-9]/', '', $phone);
        
        // Handle different formats
        // If starts with 234 and has 13 digits, replace with 0
        if (strlen($phone) === 13 && substr($phone, 0, 3) === '234') {
            $phone = '0' . substr($phone, 3);
        }
        // If starts with +234, remove the +
        elseif (strlen($phone) === 14 && substr($phone, 0, 4) === '234') {
            $phone = '0' . substr($phone, 4);
        }
        // If no leading zero and 10 digits, add leading zero
        elseif (strlen($phone) === 10 && $phone[0] !== '0') {
            $phone = '0' . $phone;
        }
        
        return $phone;
    }
    
    /**
     * Validate a referral code
     *
     * @param string $code The referral code to validate
     * @return array ['valid' => bool, 'user_id' => int|null, 'name' => string|null]
     */
    public function validateCode($code) {
        if (empty($code)) {
            return ['valid' => false, 'user_id' => null, 'name' => null];
        }
        
        // Normalize the input code
        $normalizedCode = $this->normalizePhoneNumber($code);
        
        try {
            // Try exact match first
            $stmt = $this->pdo->prepare(
                "SELECT id, first_name, last_name, phone FROM users 
                 WHERE (referral_code = ? OR phone = ?) AND status = 'active'"
            );
            $stmt->execute([$code, $normalizedCode]);
            $user = $stmt->fetch(PDO::FETCH_ASSOC);
            
            // If no exact match, try normalized match
            if (!$user) {
                $stmt = $this->pdo->prepare(
                    "SELECT id, first_name, last_name, phone FROM users 
                     WHERE status = 'active' AND (
                         REPLACE(REPLACE(REPLACE(phone, ' ', ''), '-', ''), '+', '') = ?
                         OR REPLACE(REPLACE(REPLACE(referral_code, ' ', ''), '-', ''), '+', '') = ?
                     )"
                );
                $normalizedPattern = preg_replace('/[^0-9]/', '', $code);
                $stmt->execute([$normalizedPattern, $normalizedPattern]);
                $user = $stmt->fetch(PDO::FETCH_ASSOC);
            }
            
            if ($user) {
                return [
                    'valid' => true,
                    'user_id' => $user['id'],
                    'name' => $user['first_name'] . ' ' . $user['last_name']
                ];
            }
            
            return ['valid' => false, 'user_id' => null, 'name' => null];
        } catch (PDOException $e) {
            error_log("Referral code validation error: " . $e->getMessage());
            return ['valid' => false, 'user_id' => null, 'name' => null];
        }
    }
    
    /**
     * Process referral during registration
     *
     * @param int $newUserId The newly registered user ID
     * @param string $referralCode The referral code used
     * @return array ['success' => bool, 'bonus_credited' => float]
     */
    public function processRegistration($newUserId, $referralCode) {
        if (!$this->isEnabled()) {
            return ['success' => false, 'bonus_credited' => 0];
        }
        
        if (empty($referralCode)) {
            return ['success' => false, 'bonus_credited' => 0];
        }
        
        // Normalize the referral code
        $normalizedReferralCode = $this->normalizePhoneNumber($referralCode);
        
        // Prevent self-referral - check by comparing phone numbers
        $newUser = $this->getUserById($newUserId);
        if (!$newUser) {
            return ['success' => false, 'bonus_credited' => 0, 'message' => 'User not found'];
        }
        
        // Normalize new user's phone for comparison
        $newUserPhone = $this->normalizePhoneNumber($newUser['phone']);
        $newUserReferralCode = $this->normalizePhoneNumber($newUser['referral_code']);
        
        // Check if trying to refer self (compare normalized phones)
        if ($newUserPhone === $normalizedReferralCode || $newUserReferralCode === $normalizedReferralCode) {
            return ['success' => false, 'bonus_credited' => 0, 'message' => 'Cannot refer yourself'];
        }
        
        $validation = $this->validateCode($referralCode);
        if (!$validation['valid']) {
            return ['success' => false, 'bonus_credited' => 0];
        }
        
        $referrerId = $validation['user_id'];
        
        // Prevent referring yourself by user ID check
        if ($referrerId == $newUserId) {
            return ['success' => false, 'bonus_credited' => 0, 'message' => 'Cannot refer yourself'];
        }
        
        try {
            $this->pdo->beginTransaction();
            
            // Update new user's referred_by
            $stmt = $this->pdo->prepare("UPDATE users SET referred_by = ? WHERE id = ?");
            $stmt->execute([$referrerId, $newUserId]);
            
            $referrerBonus = 0.0;
            $refereeBonus = 0.0;

            // Credit signup bonus to referrer if configured
            if ($this->settings['signup_bonus'] > 0) {
                $this->creditReferrerReward(
                    $referrerId,
                    $newUserId,
                    $this->settings['signup_bonus'],
                    'signup',
                    null
                );
                $referrerBonus += $this->settings['signup_bonus'];
            }

            // Credit welcome bonus to new user (referee) if configured
            if ($this->settings['bonus_to_referee'] > 0) {
                $this->creditWelcomeBonus($newUserId, $this->settings['bonus_to_referee']);
                $refereeBonus += $this->settings['bonus_to_referee'];
            }

            $this->pdo->commit();

            return [
                'success' => true,
                'referrer_bonus' => $referrerBonus,
                'referee_bonus' => $refereeBonus,
                'bonus_credited' => $referrerBonus + $refereeBonus,
                'referrer_id' => $referrerId,
                'referrer_name' => $validation['name'],
            ];
            
        } catch (PDOException $e) {
            $this->pdo->rollBack();
            error_log("Referral registration error: " . $e->getMessage());
            return ['success' => false, 'bonus_credited' => 0];
        }
    }
    
    /**
     * Credit signup bonus to referrer (delegates to shared wallet credit).
     */
    private function creditSignupBonus($referrerId, $referredId, $amount) {
        $this->creditReferrerReward($referrerId, $referredId, $amount, 'signup', null);
    }

    /**
     * Credit referrer reward to main wallet + lifetime referral_earnings tracker.
     */
    private function creditReferrerReward($referrerId, $referredId, $amount, $type, $transactionId = null) {
        $stmt = $this->pdo->prepare(
            "UPDATE users SET balance = balance + ?, referral_earnings = referral_earnings + ? WHERE id = ?"
        );
        $stmt->execute([$amount, $amount, $referrerId]);

        $stmt = $this->pdo->prepare(
            "INSERT INTO referral_bonuses (referrer_id, referred_id, amount, type, transaction_id, status, credited_at)
             VALUES (?, ?, ?, ?, ?, 'credited', NOW())"
        );
        $stmt->execute([$referrerId, $referredId, $amount, $type, $transactionId]);
    }
    
    /**
     * Credit welcome bonus to new user
     */
    private function creditWelcomeBonus($userId, $amount) {
        $stmt = $this->pdo->prepare(
            "UPDATE users SET balance = balance + ? WHERE id = ?"
        );
        $stmt->execute([$amount, $userId]);
    }
    
    /**
     * Process purchase commission for referrer
     *
     * @param int $userId The user who made the purchase
     * @param float $amount The purchase amount
     * @param string $transactionType Type of transaction
     * @param int $transactionId The transaction ID
     * @return array ['success' => bool, 'commission' => float]
     */
    public function processPurchaseCommission($userId, $amount, $transactionType, $transactionId) {
        if (!$this->isEnabled()) {
            return ['success' => false, 'commission' => 0];
        }

        if ($amount < $this->settings['minimum_purchase']) {
            return ['success' => false, 'commission' => 0, 'reason' => 'Below minimum purchase'];
        }

        if ($transactionId && $this->isTransactionCommissionCredited($transactionId)) {
            return ['success' => true, 'commission' => 0, 'reason' => 'Already credited'];
        }

        $stmt = $this->pdo->prepare("SELECT referred_by FROM users WHERE id = ?");
        $stmt->execute([$userId]);
        $referrerId = $stmt->fetchColumn();

        if (!$referrerId) {
            return ['success' => false, 'commission' => 0, 'reason' => 'No referrer'];
        }

        $referrer = $this->getUserById($referrerId);
        if (!$referrer || ($referrer['status'] ?? '') !== 'active') {
            return ['success' => false, 'commission' => 0, 'reason' => 'Referrer inactive'];
        }

        $totalCredited = 0.0;

        try {
            $this->pdo->beginTransaction();

            // One-time first purchase bonus (admin setting)
            if ($this->settings['first_purchase_bonus'] > 0 && !$this->hasFirstPurchaseBonus($referrerId, $userId)) {
                $this->creditReferrerReward(
                    $referrerId,
                    $userId,
                    $this->settings['first_purchase_bonus'],
                    'first_purchase',
                    null
                );
                $totalCredited += $this->settings['first_purchase_bonus'];
            }

            // Percentage commission on every qualifying purchase
            $commission = ($amount * $this->settings['purchase_commission']) / 100;
            if ($commission > 0) {
                $this->creditReferrerReward(
                    $referrerId,
                    $userId,
                    $commission,
                    'purchase',
                    $transactionId ?: null
                );
                $totalCredited += $commission;
            }

            $this->pdo->commit();

            return ['success' => true, 'commission' => $totalCredited];
        } catch (PDOException $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            error_log("Purchase commission error: " . $e->getMessage());
            return ['success' => false, 'commission' => 0];
        }
    }

    private function isTransactionCommissionCredited($transactionId) {
        try {
            $stmt = $this->pdo->prepare(
                "SELECT id FROM referral_bonuses WHERE transaction_id = ? AND type = 'purchase' LIMIT 1"
            );
            $stmt->execute([(int) $transactionId]);
            return (bool) $stmt->fetchColumn();
        } catch (PDOException $e) {
            return false;
        }
    }

    private function hasFirstPurchaseBonus($referrerId, $referredId) {
        $stmt = $this->pdo->prepare(
            "SELECT id FROM referral_bonuses
             WHERE referrer_id = ? AND referred_id = ? AND type = 'first_purchase' LIMIT 1"
        );
        $stmt->execute([$referrerId, $referredId]);
        return (bool) $stmt->fetchColumn();
    }
    
    /**
     * Get user's referral statistics
     *
     * @param int $userId
     * @return array
     */
    public function getUserStats($userId) {
        try {
            // Total referrals
            $stmt = $this->pdo->prepare(
                "SELECT COUNT(*) FROM users WHERE referred_by = ?"
            );
            $stmt->execute([$userId]);
            $totalReferrals = $stmt->fetchColumn();
            
            // Active referrals (made at least one transaction)
            $stmt = $this->pdo->prepare(
                "SELECT COUNT(DISTINCT u.id) FROM users u 
                 JOIN transactions t ON u.id = t.user_id 
                 WHERE u.referred_by = ?"
            );
            $stmt->execute([$userId]);
            $activeReferrals = $stmt->fetchColumn();
            
            // Total earnings
            $stmt = $this->pdo->prepare(
                "SELECT referral_earnings FROM users WHERE id = ?"
            );
            $stmt->execute([$userId]);
            $totalEarnings = $stmt->fetchColumn() ?: 0;
            
            // Pending earnings (not applicable for this simplified system)
            $pendingEarnings = 0;
            
            // This month's earnings
            $stmt = $this->pdo->prepare(
                "SELECT COALESCE(SUM(amount), 0) FROM referral_bonuses 
                 WHERE referrer_id = ? AND status = 'credited' 
                 AND MONTH(credited_at) = MONTH(CURRENT_DATE()) 
                 AND YEAR(credited_at) = YEAR(CURRENT_DATE())"
            );
            $stmt->execute([$userId]);
            $thisMonthEarnings = $stmt->fetchColumn() ?: 0;
            
            return [
                'total_referrals' => $totalReferrals,
                'active_referrals' => $activeReferrals,
                'total_earnings' => $totalEarnings,
                'pending_earnings' => $pendingEarnings,
                'this_month_earnings' => $thisMonthEarnings,
                'settings' => $this->getPublicSettings(),
            ];
            
        } catch (PDOException $e) {
            error_log("Get user stats error: " . $e->getMessage());
            return [
                'total_referrals' => 0,
                'active_referrals' => 0,
                'total_earnings' => 0,
                'pending_earnings' => 0,
                'this_month_earnings' => 0
            ];
        }
    }
    
    /**
     * Get list of users referred by a user
     *
     * @param int $userId
     * @param int $page
     * @param int $perPage
     * @return array
     */
    public function getUserReferrals($userId, $page = 1, $perPage = 10) {
        try {
            $offset = ($page - 1) * $perPage;
            
            $stmt = $this->pdo->prepare(
                "SELECT u.id, u.first_name, u.last_name, u.phone, u.created_at,
                        COALESCE(SUM(rb.amount), 0) as earnings_from_user
                 FROM users u
                 LEFT JOIN referral_bonuses rb ON rb.referred_id = u.id AND rb.referrer_id = ?
                 WHERE u.referred_by = ?
                 GROUP BY u.id
                 ORDER BY u.created_at DESC
                 LIMIT ? OFFSET ?"
            );
            $stmt->execute([$userId, $userId, $perPage, $offset]);
            $referrals = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            // Get total count for pagination
            $stmt = $this->pdo->prepare(
                "SELECT COUNT(*) FROM users WHERE referred_by = ?"
            );
            $stmt->execute([$userId]);
            $total = $stmt->fetchColumn();
            
            return [
                'referrals' => $referrals,
                'total' => $total,
                'pages' => ceil($total / $perPage),
                'current_page' => $page
            ];
            
        } catch (PDOException $e) {
            error_log("Get user referrals error: " . $e->getMessage());
            return ['referrals' => [], 'total' => 0, 'pages' => 0, 'current_page' => 1];
        }
    }
    
    /**
     * Get top referrers (for admin)
     *
     * @param int $limit
     * @return array
     */
    public function getTopReferrers($limit = 10) {
        try {
            $stmt = $this->pdo->prepare(
                "SELECT u.id, u.first_name, u.last_name, u.phone, u.referral_code,
                        COUNT(DISTINCT ref.id) as total_referrals,
                        u.referral_earnings as total_earnings
                 FROM users u
                 LEFT JOIN users ref ON ref.referred_by = u.id
                 WHERE u.referral_earnings > 0 OR ref.id IS NOT NULL
                 GROUP BY u.id
                 ORDER BY total_referrals DESC, total_earnings DESC
                 LIMIT ?"
            );
            $stmt->execute([$limit]);
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
            
        } catch (PDOException $e) {
            error_log("Get top referrers error: " . $e->getMessage());
            return [];
        }
    }
    
    /**
     * Get admin statistics
     *
     * @return array
     */
    public function getAdminStats() {
        try {
            // Total referrals count
            $stmt = $this->pdo->query(
                "SELECT COUNT(*) FROM users WHERE referred_by IS NOT NULL"
            );
            $totalReferrals = $stmt->fetchColumn();
            
            // Total bonuses paid
            $stmt = $this->pdo->query(
                "SELECT COALESCE(SUM(amount), 0) FROM referral_bonuses WHERE status = 'credited'"
            );
            $totalBonuses = $stmt->fetchColumn();
            
            // Pending bonuses (none in simplified system)
            $pendingBonuses = 0;
            
            // This month's referrals
            $stmt = $this->pdo->query(
                "SELECT COUNT(*) FROM users 
                 WHERE referred_by IS NOT NULL 
                 AND MONTH(created_at) = MONTH(CURRENT_DATE()) 
                 AND YEAR(created_at) = YEAR(CURRENT_DATE())"
            );
            $thisMonthReferrals = $stmt->fetchColumn();
            
            // This month's bonuses
            $stmt = $this->pdo->query(
                "SELECT COALESCE(SUM(amount), 0) FROM referral_bonuses 
                 WHERE status = 'credited' 
                 AND MONTH(credited_at) = MONTH(CURRENT_DATE()) 
                 AND YEAR(credited_at) = YEAR(CURRENT_DATE())"
            );
            $thisMonthBonuses = $stmt->fetchColumn();
            
            // Recent bonuses
            $stmt = $this->pdo->query(
                "SELECT rb.*, u1.first_name as referrer_name, u1.last_name as referrer_lastname,
                        u2.first_name as referred_name, u2.last_name as referred_lastname
                 FROM referral_bonuses rb
                 JOIN users u1 ON rb.referrer_id = u1.id
                 JOIN users u2 ON rb.referred_id = u2.id
                 ORDER BY rb.created_at DESC
                 LIMIT 10"
            );
            $recentBonuses = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            return [
                'total_referrals' => $totalReferrals,
                'total_bonuses' => $totalBonuses,
                'pending_bonuses' => $pendingBonuses,
                'this_month_referrals' => $thisMonthReferrals,
                'this_month_bonuses' => $thisMonthBonuses,
                'recent_bonuses' => $recentBonuses
            ];
            
        } catch (PDOException $e) {
            error_log("Get admin stats error: " . $e->getMessage());
            return [
                'total_referrals' => 0,
                'total_bonuses' => 0,
                'pending_bonuses' => 0,
                'this_month_referrals' => 0,
                'this_month_bonuses' => 0,
                'recent_bonuses' => []
            ];
        }
    }
    
    /**
     * Update referral settings (admin)
     *
     * @param array $settings
     * @return bool
     */
    public function updateSettings($settings) {
        try {
            $this->pdo->beginTransaction();
            
            $fields = [
                'referral_enabled',
                'referral_signup_bonus',
                'referral_bonus_to_referee',
                'referral_first_purchase_bonus',
                'referral_purchase_commission',
                'referral_minimum_purchase',
            ];
            
            $stmt = $this->pdo->prepare(
                "INSERT INTO settings (name, value, type, description) 
                 VALUES (?, ?, 'string', '') 
                 ON DUPLICATE KEY UPDATE value = VALUES(value)"
            );
            
            foreach ($fields as $field) {
                if (isset($settings[$field])) {
                    $stmt->execute([$field, $settings[$field]]);
                }
            }
            
            $this->pdo->commit();
            
            // Reload settings
            $this->loadSettings();
            
            return true;
            
        } catch (PDOException $e) {
            $this->pdo->rollBack();
            error_log("Update settings error: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Get a user by ID
     */
    private function getUserById($userId) {
        $stmt = $this->pdo->prepare("SELECT * FROM users WHERE id = ?");
        $stmt->execute([$userId]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }
}
