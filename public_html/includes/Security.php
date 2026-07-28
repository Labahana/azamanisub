<?php
/**
 * Security Class
 *
 * Handles security-related functions like CSRF protection.
 */
class Security {
    /**
     * Generate a CSRF token and store it in the session.
     *
     * @return string The generated token.
     */
    public static function generateCsrfToken() {
        if (empty($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }
        return $_SESSION['csrf_token'];
    }

    /**
     * Get the hidden input field for the CSRF token.
     */
    public static function getCsrfInput() {
        $token = self::generateCsrfToken();
        echo '<input type="hidden" name="csrf_token" value="' . e($token) . '">';
    }

    /**
     * Validate a CSRF token from a POST request.
     *
     * @return bool True if valid, false otherwise.
     */
    public static function validateCsrfToken() {
        if (!isset($_POST['csrf_token']) || !isset($_SESSION['csrf_token'])) {
            return false;
        }
        if (!hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])) {
            return false;
        }
        // Token is valid, unset it to prevent reuse (optional, but good practice for some workflows)
        // unset($_SESSION['csrf_token']);
        return true;
    }
}
