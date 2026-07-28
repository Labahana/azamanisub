<?php
/**
 * ResellerAPI Class
 * 
 * Core handler for reseller API authentication, rate limiting, and logging.
 */

defined('APP_RUNNING') or die('Direct access forbidden');

class ResellerAPI {
    private $pdo;
    private $user = null;
    private $apiKey = null;
    private $apiKeyRecord = null;
    private $isJwt = false;
    
    public function __construct() {
        $this->pdo = Database::getInstance()->getConnection();
    }
    
    /**
     * Authenticate API request using API key from header or body.
     * 
     * @return bool True if authenticated, false otherwise.
     */
    public function authenticate() {
        // Check Authorization header first
        $authHeader = $this->getAuthHeader();
        
        $token = null;
        if (preg_match('/(?:Bearer|Token)\s+(.+)/i', $authHeader, $matches)) {
            $token = trim($matches[1]);
        } else {
            // Fallback: check for token in request parameters (GET/POST/JSON)
            // Note: In index.php, we already parsed JSON into $request, but we don't have it here.
            // We'll check the globals as a fallback.
            $token = $_REQUEST['api_key'] ?? $_REQUEST['token'] ?? null;
            
            // If still empty, try to get it from the raw input if it hasn't been read
            if (empty($token)) {
                $input = json_decode(file_get_contents('php://input'), true);
                $token = $input['api_key'] ?? $input['token'] ?? null;
            }
        }
        
        if (empty($token)) {
            return false;
        }
        
        // Try JWT auth first (JWT tokens contain dots, API keys start with vtu_)
        if (substr_count($token, '.') === 2 && strpos($token, 'vtu_') !== 0) {
            return $this->authenticateJwt($token);
        }
        
        // Fall back to API key auth
        $this->apiKey = $token;
        
        // Lookup API key in database
        $stmt = $this->pdo->prepare("
            SELECT ak.*, u.id as user_id, u.email, u.first_name, u.last_name, u.balance, u.status as user_status, u.role
            FROM reseller_api_keys ak
            JOIN users u ON ak.user_id = u.id
            WHERE ak.api_key = ? AND ak.status = 'active'
        ");
        $stmt->execute([$token]);
        $record = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$record) {
            return false;
        }
        
        if ($record['user_status'] !== 'active') {
            return false;
        }
        
        $this->apiKeyRecord = $record;
        $this->user = [
            'id' => $record['user_id'],
            'email' => $record['email'],
            'first_name' => $record['first_name'],
            'last_name' => $record['last_name'],
            'balance' => $record['balance'],
            'role' => $record['role'] ?? 'user'
        ];
        
        // Update last used timestamp
        $this->pdo->prepare("UPDATE reseller_api_keys SET last_used_at = NOW(), request_count = request_count + 1 WHERE id = ?")
            ->execute([$record['id']]);
        
        return true;
    }

    /**
     * Helper to get Authorization header reliably.
     */
    private function getAuthHeader() {
        if (isset($_SERVER['Authorization'])) {
            return $_SERVER['Authorization'];
        } elseif (isset($_SERVER['HTTP_AUTHORIZATION'])) {
            return $_SERVER['HTTP_AUTHORIZATION'];
        } elseif (isset($_SERVER['REDIRECT_HTTP_AUTHORIZATION'])) {
            return $_SERVER['REDIRECT_HTTP_AUTHORIZATION'];
        } elseif (function_exists('getallheaders')) {
            $headers = getallheaders();
            foreach ($headers as $name => $value) {
                if (strtolower($name) === 'authorization') {
                    return $value;
                }
            }
        }
        return '';
    }
    
    /**
     * Authenticate using JWT token.
     * Mobile app users are always treated as regular users (not resellers).
     */
    private function authenticateJwt(string $token): bool {
        $payload = JWT::verify($token);
        
        if (!$payload || ($payload['type'] ?? '') !== 'access') {
            return false;
        }
        
        $userId = $payload['sub'] ?? null;
        if (!$userId) {
            return false;
        }
        
        // Fetch fresh user data from DB (including PIN fields for transaction verification)
        $stmt = $this->pdo->prepare("SELECT id, email, first_name, last_name, balance, status, role, transaction_pin, pin_attempts, pin_locked_until FROM users WHERE id = ?");
        $stmt->execute([$userId]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$user || $user['status'] !== 'active') {
            return false;
        }
        
        $this->isJwt = true;
        $this->user = [
            'id' => $user['id'],
            'email' => $user['email'],
            'first_name' => $user['first_name'],
            'last_name' => $user['last_name'],
            'balance' => $user['balance'],
            'role' => $user['role'] ?? 'user',
            'transaction_pin' => $user['transaction_pin'],
            'pin_attempts' => (int)($user['pin_attempts'] ?? 0),
            'pin_locked_until' => $user['pin_locked_until']
        ];
        
        return true;
    }
    
    /**
     * Check if current auth is JWT (mobile app).
     */
    public function isJwtAuth(): bool {
        return $this->isJwt;
    }
    
    /**
     * Verify transaction PIN for mobile app (JWT) users.
     * Includes lockout logic: 3 failed attempts = 15 min lock.
     *
     * @param string $pin The PIN entered by the user.
     * @return array ['success' => bool, 'message' => string]
     */
    public function verifyTransactionPin(string $pin): array {
        $user = $this->getUser();
        if (!$user) {
            return ['success' => false, 'message' => 'User not authenticated'];
        }
        
        // Check if account is PIN-locked
        if (!empty($user['pin_locked_until']) && strtotime($user['pin_locked_until']) > time()) {
            $remaining = ceil((strtotime($user['pin_locked_until']) - time()) / 60);
            return ['success' => false, 'message' => "Account is locked due to too many failed PIN attempts. Try again in {$remaining} minute(s)."];
        }
        
        // Check if PIN is empty
        if (empty($pin)) {
            return ['success' => false, 'message' => 'Transaction PIN is required'];
        }
        
        // Verify PIN
        if (!password_verify($pin, $user['transaction_pin'] ?? '')) {
            // Increment failed attempts
            $newAttempts = ($user['pin_attempts'] ?? 0) + 1;
            
            if ($newAttempts >= 3) {
                $lockTime = date('Y-m-d H:i:s', time() + (15 * 60));
                $this->pdo->prepare("UPDATE users SET pin_attempts = ?, pin_locked_until = ? WHERE id = ?")
                    ->execute([$newAttempts, $lockTime, $user['id']]);
                return ['success' => false, 'message' => 'Too many failed PIN attempts. Account locked for 15 minutes.'];
            } else {
                $this->pdo->prepare("UPDATE users SET pin_attempts = ? WHERE id = ?")
                    ->execute([$newAttempts, $user['id']]);
                $remaining = 3 - $newAttempts;
                return ['success' => false, 'message' => "Invalid PIN. You have {$remaining} attempt(s) remaining."];
            }
        }
        
        // PIN is correct — reset attempts
        $this->pdo->prepare("UPDATE users SET pin_attempts = 0, pin_locked_until = NULL WHERE id = ?")
            ->execute([$user['id']]);
        
        return ['success' => true, 'message' => 'PIN verified'];
    }
    
    /**
     * Check rate limit for current API key.
     * 
     * @return bool True if within limit, false if exceeded.
     */
    public function checkRateLimit() {
        if (!$this->apiKeyRecord) return false;
        
        $limit = $this->apiKeyRecord['rate_limit'] ?? 100;
        $keyId = $this->apiKeyRecord['id'];
        
        // Count requests in last minute
        $stmt = $this->pdo->prepare("
            SELECT COUNT(*) as count 
            FROM api_request_logs 
            WHERE api_key_id = ? AND created_at > DATE_SUB(NOW(), INTERVAL 1 MINUTE)
        ");
        $stmt->execute([$keyId]);
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        
        return ($result['count'] ?? 0) < $limit;
    }
    
    /**
     * Get current authenticated user.
     * 
     * @return array|null User data.
     */
    public function getUser() {
        return $this->user;
    }
    
    /**
     * Get user's current balance.
     * 
     * @return float Balance amount.
     */
    public function getBalance() {
        if (!$this->user) return 0;
        
        $stmt = $this->pdo->prepare("SELECT balance FROM users WHERE id = ?");
        $stmt->execute([$this->user['id']]);
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        return (float)($result['balance'] ?? 0);
    }
    
    /**
     * Deduct amount from user balance.
     * 
     * @param float $amount Amount to deduct.
     * @return bool Success status.
     */
    public function deductBalance($amount) {
        if (!$this->user || $amount <= 0) return false;
        
        $stmt = $this->pdo->prepare("UPDATE users SET balance = balance - ? WHERE id = ? AND balance >= ?");
        $result = $stmt->execute([$amount, $this->user['id'], $amount]);
        
        return $result && $stmt->rowCount() > 0;
    }
    
    /**
     * Log API request/response.
     * 
     * @param string $endpoint API endpoint.
     * @param string $method HTTP method.
     * @param array $request Request body.
     * @param int $responseCode HTTP response code.
     * @param array $response Response body.
     * @param int $executionTime Execution time in ms.
     */
    public function logRequest($endpoint, $method, $request, $responseCode, $response, $executionTime = 0) {
        try {
            $stmt = $this->pdo->prepare("
                INSERT INTO api_request_logs
                (user_id, api_key_id, endpoint, method, request_data, status_code, response_data, ip_address)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?)
            ");

            $stmt->execute([
                $this->user['id'] ?? 0,
                $this->apiKeyRecord['id'] ?? 0,
                $endpoint,
                $method,
                json_encode($this->redactSensitiveData($request)),
                $responseCode,
                json_encode($this->redactSensitiveData($response)),
                $_SERVER['REMOTE_ADDR'] ?? ''
            ]);
        } catch (Exception $e) {
            error_log("API Log Error: " . $e->getMessage());
        }
    }

    /**
     * Redact sensitive keys from an array.
     */
    private function redactSensitiveData($data) {
        if (!is_array($data)) return $data;
        $sensitiveKeys = ['api_key', 'password', 'transaction_pin', 'secret_key', 'token', 'Authorization'];
        foreach ($data as $key => $value) {
            if (in_array($key, $sensitiveKeys)) {
                $data[$key] = '***REDACTED***';
            } elseif (is_array($value)) {
                $data[$key] = $this->redactSensitiveData($value);
            }
        }
        return $data;
    }
    
    /**
     * Generate new API key for user.
     * 
     * @param int $userId User ID.
     * @param string $name Key name.
     * @return array API key and secret.
     */
    public static function generateApiKey($userId, $name = 'Default Key') {
        $pdo = Database::getInstance()->getConnection();
        
        // Check max keys (3 per user)
        $stmt = $pdo->prepare("SELECT COUNT(*) as count FROM reseller_api_keys WHERE user_id = ? AND status != 'revoked'");
        $stmt->execute([$userId]);
        if (($stmt->fetch()['count'] ?? 0) >= 3) {
            return ['success' => false, 'message' => 'Maximum API keys reached (3)'];
        }
        
        $apiKey = 'vtu_' . bin2hex(random_bytes(24)); // 52 chars total
        $secretKey = 'sk_' . bin2hex(random_bytes(28)); // 59 chars total

        $stmt = $pdo->prepare("
            INSERT INTO reseller_api_keys (user_id, api_key, secret_key, name)
            VALUES (?, ?, ?, ?)
        ");
        $stmt->execute([$userId, $apiKey, $secretKey, $name]);

        return [
            'success' => true,
            'api_key' => $apiKey,
            'secret_key' => $secretKey
        ];
    }
    
    /**
     * Success response helper.
     */
    public static function success($message, $data = []) {
        return [
            'status' => 'success',
            'message' => $message,
            'data' => $data
        ];
    }
    
    /**
     * Error response helper.
     */
    public static function error($message, $code = 'ERROR', $httpCode = 400) {
        http_response_code($httpCode);
        return [
            'status' => 'error',
            'message' => $message,
            'code' => $code
        ];
    }
}
?>
