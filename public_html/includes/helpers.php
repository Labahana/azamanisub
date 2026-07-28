<?php
/**
 * Global Helper Functions
 *
 * Contains various utility functions accessible throughout the application.
 */

// Prevent direct script access
defined('APP_RUNNING') or die('Direct access forbidden');

/**
 * Get a setting from the database.
 * Caches the settings for the duration of the request to avoid multiple DB queries.
 *
 * @param string $key The setting key.
 * @param mixed $default The default value to return if the key is not found.
 * @return mixed The setting value.
 */
function getSetting($key, $default = null) {
    static $settings = null;

    if ($settings === null) {
        $settings = [];
        try {
            $pdo = Database::getInstance()->getConnection();
            $stmt = $pdo->query("SELECT name, value FROM settings");
            while ($row = $stmt->fetch()) {
                $settings[$row['name']] = $row['value'];
            }
        } catch (PDOException $e) {
            // Log the error and return default values to prevent site crash
            error_log("Could not fetch settings from database: " . $e->getMessage());
        }
    }

    return $settings[$key] ?? $default;
}

/**
 * Alias for getSetting() — kept for compatibility with call sites using snake_case.
 *
 * @param string $key The setting key.
 * @param mixed $default The default value to return if the key is not found.
 * @return mixed The setting value.
 */
function get_setting($key, $default = null) {
    return getSetting($key, $default);
}

/**
 * Sanitize output to prevent XSS.
 *
 * @param string|null $data The data to sanitize.
 * @return string The sanitized data.
 */
function e($data) {
    return htmlspecialchars((string) $data, ENT_QUOTES, 'UTF-8');
}

/**
 * Generate a URL for the application.
 *
 * @param string $path The path to append to the base URL.
 * @return string The full URL.
 */
function url($path = '') {
    return BASE_URL . '/' . ltrim($path, '/');
}

/**
 * Redirect to a specified path.
 *
 * @param string $path The path to redirect to.
 */
function redirect($path) {
    $url = url($path);
    
    // If headers already sent, use JavaScript redirect as fallback
    if (headers_sent()) {
        echo '<script>window.location.href = "' . $url . '";</script>';
        echo '<noscript><meta http-equiv="refresh" content="0;url=' . $url . '"></noscript>';
        exit();
    }
    
    header('Location: ' . $url);
    exit();
}

/**
 * Format an amount into a currency string (Naira).
 *
 * @param float $amount The amount to format.
 * @param bool $withSymbol Whether to include the Naira symbol.
 * @return string The formatted currency string.
 */
function format_price($amount, $withSymbol = true) {
    $symbol = $withSymbol ? '₦' : '';
    return $symbol . number_format((float) $amount, 2);
}

/**
 * Generate a random string of a specified length.
 *
 * @param int $length The length of the string to generate.
 * @return string The random string.
 */
function generate_random_string($length = 10) {
    return substr(bin2hex(random_bytes(ceil($length / 2))), 0, $length);
}

/**
 * Mask a sensitive string for display (e.g. BVN/NIN).
 */
function mask_string($value, int $visible = 4) {
    $value = (string) $value;
    $len = strlen($value);
    if ($len <= $visible) {
        return str_repeat('*', $len);
    }
    return str_repeat('*', $len - $visible) . substr($value, -$visible);
}

/**
 * Strip non-digits from ID numbers (BVN/NIN).
 */
function sanitize_id_number($value) {
    return preg_replace('/\D+/', '', (string) $value);
}

/**
 * Normalize Nigerian phone numbers for PaymentPoint (local 11-digit format).
 */
function normalize_nigerian_phone($phone) {
    $digits = preg_replace('/\D+/', '', (string) $phone);
    if ($digits === '') {
        return '';
    }
    if (strpos($digits, '234') === 0 && strlen($digits) >= 13) {
        return '0' . substr($digits, 3);
    }
    if ($digits[0] !== '0' && strlen($digits) === 10) {
        return '0' . $digits;
    }
    return $digits;
}

/**
 * Normalize network name/code for comparison (e.g. Etisalat → 9mobile).
 */
function normalize_network_key($name) {
    $key = strtolower(trim((string) $name));
    $aliases = [
        'etisalat' => '9mobile',
        '9 mobile' => '9mobile',
    ];

    return $aliases[$key] ?? $key;
}

/**
 * Validate and normalize a Nigerian phone number for airtime/data purchases.
 *
 * @return array{valid: bool, normalized: ?string, message: string}
 */
function validate_purchase_phone($phone) {
    $phone = preg_replace('/[\s\-\(\)\.\+]+/', '', (string) $phone);

    if (strpos($phone, '234') === 0 && strlen($phone) === 13) {
        $phone = '0' . substr($phone, 3);
    } elseif (preg_match('/^[789]\d{9}$/', $phone)) {
        $phone = '0' . $phone;
    }

    if (!preg_match('/^0[789]\d{9}$/', $phone)) {
        return [
            'valid' => false,
            'normalized' => null,
            'message' => 'Please enter a valid 11-digit Nigerian phone number.',
        ];
    }

    return [
        'valid' => true,
        'normalized' => $phone,
        'message' => '',
    ];
}

/**
 * PaymentPoint requires a customer email; synthesize one when missing.
 */
function paymentpoint_customer_email(array $user) {
    $email = trim((string) ($user['email'] ?? ''));
    if ($email !== '' && filter_var($email, FILTER_VALIDATE_EMAIL)) {
        return $email;
    }

    $phone = preg_replace('/\D+/', '', (string) ($user['phone'] ?? ''));
    if ($phone !== '') {
        return $phone . '@wallet.' . preg_replace('/[^a-z0-9.-]+/i', '', (string) parse_url(BASE_URL, PHP_URL_HOST));
    }

    return 'user' . (int) ($user['id'] ?? 0) . '@wallet.local';
}

/**
 * Cached column list for users table (schema-aware queries).
 *
 * @return array<string, true>
 */
function users_table_columns(PDO $pdo) {
    static $cache = null;
    if (is_array($cache)) {
        return $cache;
    }

    $cache = [];
    try {
        $stmt = $pdo->query('SHOW COLUMNS FROM users');
        while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
            if (!empty($row['Field'])) {
                $cache[(string) $row['Field']] = true;
            }
        }
    } catch (PDOException $e) {
        error_log('users_table_columns failed: ' . $e->getMessage());
    }

    return $cache;
}

/**
 * Whether a column exists on users (uses cached SHOW COLUMNS).
 */
function users_has_column(PDO $pdo, string $column) {
    return isset(users_table_columns($pdo)[$column]);
}

/**
 * Whether users table has columns required for BVN/NIN wallet KYC.
 */
function users_kyc_ready(PDO $pdo) {
    return users_has_column($pdo, 'bvn')
        && users_has_column($pdo, 'nin')
        && users_has_column($pdo, 'kyc_submitted_at');
}

/**
 * Build a comma-separated SELECT list using only columns that exist.
 *
 * @param list<string> $desired
 */
function users_select_columns(PDO $pdo, array $desired) {
    $available = users_table_columns($pdo);
    $cols = [];
    foreach ($desired as $column) {
        if (isset($available[$column])) {
            $cols[] = $column;
        }
    }

    return $cols !== [] ? implode(', ', $cols) : 'id';
}

/**
 * Load a user row for wallet / virtual-account flows.
 * Selects only columns that exist so partial KYC migrations still work.
 *
 * @return array<string, mixed>|null
 */
function fetch_user_wallet_record(PDO $pdo, int $userId) {
    $desired = [
        'id', 'email', 'first_name', 'last_name', 'phone', 'bvn', 'nin', 'kyc_submitted_at',
        'virtual_bank_name', 'virtual_account_number', 'virtual_account_name',
        'virtual_account_provider', 'virtual_accounts_json', 'monnify_account_reference',
        'paymentpoint_customer_id',
    ];
    $sql = 'SELECT ' . users_select_columns($pdo, $desired) . ' FROM users WHERE id = ? LIMIT 1';

    try {
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$userId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return is_array($row) ? $row : null;
    } catch (PDOException $e) {
        error_log('fetch_user_wallet_record failed: ' . $e->getMessage());
        return null;
    }
}

/**
 * Load a user row for mobile app auth responses (login/register/refresh).
 * Uses only columns that exist; maps wallet_balance → balance when needed.
 *
 * @return array<string, mixed>|null
 */
function fetch_user_app_auth_row(PDO $pdo, int $userId) {
    $desired = [
        'id', 'first_name', 'last_name', 'email', 'phone', 'password', 'status', 'role',
        'balance', 'wallet_balance', 'referral_code', 'referral_earnings',
        'login_locked_until', 'login_attempts',
    ];
    $sql = 'SELECT ' . users_select_columns($pdo, $desired) . ' FROM users WHERE id = ? LIMIT 1';

    try {
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$userId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!is_array($row)) {
            return null;
        }

        if (!isset($row['balance']) && isset($row['wallet_balance'])) {
            $row['balance'] = $row['wallet_balance'];
        }

        return $row;
    } catch (PDOException $e) {
        error_log('fetch_user_app_auth_row failed: ' . $e->getMessage());
        return null;
    }
}

/**
 * Load a user row for mobile app login by phone (schema-aware).
 *
 * @return array<string, mixed>|null
 */
function fetch_user_app_auth_by_phone(PDO $pdo, string $phone) {
    $phone = normalize_nigerian_phone($phone);
    if ($phone === '') {
        return null;
    }

    $desired = [
        'id', 'first_name', 'last_name', 'email', 'phone', 'password', 'status', 'role',
        'balance', 'wallet_balance', 'referral_code', 'referral_earnings',
        'login_locked_until', 'login_attempts',
    ];
    $sql = 'SELECT ' . users_select_columns($pdo, $desired) . ' FROM users WHERE phone = ? LIMIT 1';

    try {
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$phone]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!is_array($row)) {
            return null;
        }

        if (!isset($row['balance']) && isset($row['wallet_balance'])) {
            $row['balance'] = $row['wallet_balance'];
        }

        return $row;
    } catch (PDOException $e) {
        error_log('fetch_user_app_auth_by_phone failed: ' . $e->getMessage());
        return null;
    }
}

/**
 * Build the user object returned by app login/register/refresh endpoints.
 *
 * @param array<string, mixed> $user
 * @return array<string, mixed>
 */
function format_app_auth_user_payload(array $user) {
    return [
        'id'                => $user['id'],
        'first_name'        => $user['first_name'] ?? '',
        'last_name'         => $user['last_name'] ?? '',
        'email'             => $user['email'] ?? '',
        'phone'             => $user['phone'] ?? '',
        'balance'           => number_format((float) ($user['balance'] ?? 0), 2, '.', ''),
        'referral_code'     => $user['referral_code'] ?? ($user['phone'] ?? ''),
        'referral_earnings' => number_format((float) ($user['referral_earnings'] ?? 0), 2, '.', ''),
        'role'              => $user['role'] ?? 'user',
    ];
}

/**
 * Record a failed app login attempt when lockout columns exist.
 */
function record_app_login_failure(PDO $pdo, int $userId): void {
    if (!users_has_column($pdo, 'login_attempts')) {
        return;
    }

    try {
        $pdo->prepare('UPDATE users SET login_attempts = COALESCE(login_attempts, 0) + 1 WHERE id = ?')
            ->execute([$userId]);

        if (users_has_column($pdo, 'login_locked_until')) {
            $pdo->prepare(
                'UPDATE users SET login_locked_until = DATE_ADD(NOW(), INTERVAL 15 MINUTE)
                 WHERE id = ? AND COALESCE(login_attempts, 0) >= 5'
            )->execute([$userId]);
        }
    } catch (PDOException $e) {
        error_log('record_app_login_failure failed: ' . $e->getMessage());
    }
}

/**
 * Clear failed app login counters after a successful login.
 */
function clear_app_login_attempts(PDO $pdo, int $userId): void {
    $sets = [];
    if (users_has_column($pdo, 'login_attempts')) {
        $sets[] = 'login_attempts = 0';
    }
    if (users_has_column($pdo, 'login_locked_until')) {
        $sets[] = 'login_locked_until = NULL';
    }
    if ($sets === []) {
        return;
    }

    try {
        $pdo->prepare('UPDATE users SET ' . implode(', ', $sets) . ' WHERE id = ?')
            ->execute([$userId]);
    } catch (PDOException $e) {
        error_log('clear_app_login_attempts failed: ' . $e->getMessage());
    }
}

/**
 * Load balance + KYC fields for wallet API payloads.
 *
 * @return array<string, mixed>
 */
function fetch_user_wallet_balance_row(PDO $pdo, int $userId) {
    $desired = [
        'balance', 'referral_earnings', 'bvn', 'nin', 'kyc_submitted_at', 'virtual_account_number',
    ];
    $sql = 'SELECT ' . users_select_columns($pdo, $desired) . ' FROM users WHERE id = ? LIMIT 1';

    try {
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$userId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return is_array($row) ? $row : [];
    } catch (PDOException $e) {
        error_log('fetch_user_wallet_balance_row failed: ' . $e->getMessage());
        return [];
    }
}

/**
 * Add KYC / virtual-account flags for user-facing templates.
 *
 * @param array<string, mixed>|false|null $user
 * @return array<string, mixed>|null
 */
function enrich_user_kyc($user) {
    if (!is_array($user)) {
        return null;
    }

    $user['has_bvn'] = !empty($user['bvn']);
    $user['has_nin'] = !empty($user['nin']);
    $user['has_kyc'] = $user['has_bvn'] || $user['has_nin'];
    $user['kyc_id_type'] = $user['has_bvn'] ? 'bvn' : ($user['has_nin'] ? 'nin' : null);
    $user['has_virtual_account'] = !empty($user['virtual_account_number']);
    $user['bvn_masked'] = $user['has_bvn'] ? mask_string((string) $user['bvn']) : null;
    $user['nin_masked'] = $user['has_nin'] ? mask_string((string) $user['nin']) : null;
    $user['kyc_id_masked'] = $user['bvn_masked'] ?? $user['nin_masked'];

    unset($user['bvn'], $user['nin'], $user['virtual_accounts_json']);

    return $user;
}

/**
 * Support contact channels for site/app.
 *
 * @return array{email:string,whatsapp_number:string,whatsapp_link:string,whatsapp_group_link:string}
 */
function support_contacts(): array {
    $email = trim((string) get_setting('contact_email', 'support@azamanisub.com.ng'));
    $number = preg_replace('/\D+/', '', (string) get_setting('whatsapp_number', ''));
    $group = trim((string) get_setting('whatsapp_group_link', ''));
    $link = $number !== '' ? 'https://wa.me/' . $number : '';

    if ($group !== '' && !preg_match('#^https?://#i', $group)) {
        $group = '';
    }

    return [
        'email' => $email,
        'whatsapp_number' => $number,
        'whatsapp_link' => $link,
        'whatsapp_group_link' => $group,
    ];
}

