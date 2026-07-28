<?php
/**
 * JWT (JSON Web Token) Class
 *
 * Lightweight, pure PHP JWT implementation using HMAC-SHA256.
 * No external libraries required.
 */

defined('APP_RUNNING') or die('Direct access forbidden');

class JWT {
    
    /**
     * Encode a payload into a JWT token.
     *
     * @param array $payload The data to encode.
     * @param string $secret The signing secret key.
     * @param int $expiry Expiry time in seconds from now (default: 24 hours).
     * @return string The JWT token string.
     */
    public static function encode(array $payload, string $secret, int $expiry = 86400): string {
        // Header
        $header = self::base64UrlEncode(json_encode([
            'alg' => 'HS256',
            'typ' => 'JWT'
        ]));
        
        // Add standard claims
        $payload['iat'] = time();
        $payload['exp'] = time() + $expiry;
        $payload['jti'] = bin2hex(random_bytes(16)); // Unique token ID
        
        $payloadEncoded = self::base64UrlEncode(json_encode($payload));
        
        // Signature
        $signature = self::base64UrlEncode(
            hash_hmac('sha256', "$header.$payloadEncoded", $secret, true)
        );
        
        return "$header.$payloadEncoded.$signature";
    }
    
    /**
     * Decode and verify a JWT token.
     *
     * @param string $token The JWT token string.
     * @param string $secret The signing secret key.
     * @return array|false The decoded payload, or false if invalid/expired.
     */
    public static function decode(string $token, string $secret) {
        $parts = explode('.', $token);
        
        if (count($parts) !== 3) {
            return false;
        }
        
        [$header, $payload, $signature] = $parts;
        
        // Verify signature
        $expectedSignature = self::base64UrlEncode(
            hash_hmac('sha256', "$header.$payload", $secret, true)
        );
        
        if (!hash_equals($expectedSignature, $signature)) {
            return false;
        }
        
        // Decode payload
        $data = json_decode(self::base64UrlDecode($payload), true);
        
        if (!$data) {
            return false;
        }
        
        // Check expiry
        if (isset($data['exp']) && $data['exp'] < time()) {
            return false;
        }
        
        return $data;
    }
    
    /**
     * Create an access token for a user.
     *
     * @param array $user User data (id, first_name, last_name, email, role).
     * @param int $expiry Expiry in seconds (default: 24 hours).
     * @return string JWT access token.
     */
    public static function createAccessToken(array $user, int $expiry = 86400): string {
        $secret = defined('ENCRYPTION_KEY') ? ENCRYPTION_KEY : 'default_jwt_secret_change_me';
        
        return self::encode([
            'sub' => $user['id'],
            'name' => ($user['first_name'] ?? '') . ' ' . ($user['last_name'] ?? ''),
            'email' => $user['email'] ?? '',
            'role' => $user['role'] ?? 'user',
            'type' => 'access'
        ], $secret, $expiry);
    }
    
    /**
     * Create a refresh token for a user.
     *
     * @param array $user User data.
     * @param int $expiry Expiry in seconds (default: 30 days).
     * @return string JWT refresh token.
     */
    public static function createRefreshToken(array $user, int $expiry = 2592000): string {
        $secret = defined('ENCRYPTION_KEY') ? ENCRYPTION_KEY : 'default_jwt_secret_change_me';
        
        return self::encode([
            'sub' => $user['id'],
            'type' => 'refresh'
        ], $secret, $expiry);
    }
    
    /**
     * Verify and decode a token using the app's encryption key.
     *
     * @param string $token JWT token.
     * @return array|false Decoded payload or false.
     */
    public static function verify(string $token) {
        $secret = defined('ENCRYPTION_KEY') ? ENCRYPTION_KEY : 'default_jwt_secret_change_me';
        return self::decode($token, $secret);
    }
    
    // --- Helpers ---
    
    private static function base64UrlEncode(string $data): string {
        return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
    }
    
    private static function base64UrlDecode(string $data): string {
        return base64_decode(strtr($data, '-_', '+/'));
    }
}
?>
