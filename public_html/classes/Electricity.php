<?php
/**
 * Electricity Class
 *
 * Handles logic related to electricity bill payments.
 * Provider API:
 *   POST /api/electricity/         — purchase
 *   POST /api/electricity/verify   — verify meter
 */

defined('APP_RUNNING') or die('Direct access forbidden');

class Electricity {
    private $pdo;

    public function __construct() {
        $this->pdo = Database::getInstance()->getConnection();
    }

    public function getDiscos() {
        try {
            $stmt = $this->pdo->query(
                "SELECT id, name, code FROM electricity_discos WHERE status = 'active' ORDER BY name ASC"
            );
            return $stmt->fetchAll();
        } catch (PDOException $e) {
            return [];
        }
    }

    /**
     * Verify a meter number via provider API.
     */
    public function verifyMeter(int $discoId, string $meterNumber, string $meterType = 'prepaid') {
        try {
            $meterNumber = trim($meterNumber);
            $meterType = strtolower(trim($meterType));
            if (!in_array($meterType, ['prepaid', 'postpaid'], true)) {
                $meterType = 'prepaid';
            }

            if ($meterNumber === '' || strlen($meterNumber) < 10 || strlen($meterNumber) > 20) {
                return ['success' => false, 'message' => 'Meter number must be 10–20 characters.'];
            }

            $resolved = $this->resolveApiConfig();
            if (!$resolved['ok']) {
                $this->logEvent('verify_blocked', $resolved['message'] ?? 'unknown', [
                    'reason' => $resolved['reason'] ?? 'unknown',
                ]);
                return ['success' => false, 'message' => $resolved['message']];
            }
            $apiConfig = $resolved['config'];

            $discoStmt = $this->pdo->prepare("SELECT * FROM electricity_discos WHERE id = ? AND status = 'active'");
            $discoStmt->execute([$discoId]);
            $disco = $discoStmt->fetch();

            if (!$disco) {
                return ['success' => false, 'message' => 'Invalid DISCO.'];
            }

            $payload = [
                'provider_code' => $this->resolveProviderCode($disco),
                'meter_number' => $meterNumber,
                'meter_type' => $meterType,
            ];

            $headers = ApiHandler::buildProviderHeaders($apiConfig);
            $verifyUrl = $this->buildApiUrl($apiConfig, '/api/electricity/verify');
            $response = ApiHandler::post($verifyUrl, $payload, $headers, true);

            $parsed = $this->parseVerifyResponse($response);
            if ($parsed['success']) {
                return $parsed;
            }

            $failMessage = $parsed['message'] ?? ($response['message'] ?? 'Could not verify meter.');
            $this->logEvent('verify_failed', $failMessage, [
                'url' => $verifyUrl,
                'http_code' => $response['http_code'] ?? null,
                'provider_code' => $payload['provider_code'],
                'meter_number' => $this->maskAccountNumber($meterNumber),
                'meter_type' => $meterType,
                'provider_response' => $this->truncateForLog($response['raw'] ?? null),
            ]);

            return [
                'success' => false,
                'message' => $failMessage,
            ];
        } catch (Exception $e) {
            error_log('[Electricity] Verify exception: ' . $e->getMessage());
            return ['success' => false, 'message' => 'Verification service unavailable.'];
        }
    }

    /**
     * Process an electricity bill payment.
     */
    public function purchase(int $userId, int $discoId, string $meterNumber, float $amount, string $meterType = 'prepaid') {
        $transactionId = null;
        $finalCost = 0;

        try {
            $meterNumber = trim($meterNumber);
            $meterType = strtolower(trim($meterType));
            if (!in_array($meterType, ['prepaid', 'postpaid'], true)) {
                $meterType = 'prepaid';
            }

            if ($meterNumber === '' || strlen($meterNumber) < 10 || strlen($meterNumber) > 20) {
                throw new Exception("Invalid meter number. Enter 10–20 characters.");
            }

            $apiConfig = $this->resolveApiConfig();
            if (!$apiConfig['ok']) {
                $this->logEvent('purchase_blocked', $apiConfig['message'] ?? 'unknown', [
                    'reason' => $apiConfig['reason'] ?? 'unknown',
                    'user_id' => $userId,
                ]);
                throw new Exception($apiConfig['message']);
            }
            $apiConfig = $apiConfig['config'];

            $pingHeaders = ApiHandler::buildProviderHeaders($apiConfig);
            if (!ApiHandler::isAvailable(rtrim($apiConfig['base_url'], '/') . '/', $pingHeaders, 5)) {
                throw new Exception("Electricity network is currently unavailable. Please try again in a few minutes.");
            }

            $userStmt = $this->pdo->prepare("SELECT * FROM users WHERE id = ?");
            $userStmt->execute([$userId]);
            $user = $userStmt->fetch();

            $discoStmt = $this->pdo->prepare("SELECT * FROM electricity_discos WHERE id = ? AND status = 'active'");
            $discoStmt->execute([$discoId]);
            $disco = $discoStmt->fetch();

            if (!$user || !$disco) {
                throw new Exception("Invalid user or DISCO.");
            }

            if ($amount < 100) {
                throw new Exception("Minimum amount is ₦100.");
            }

            if ($amount > 100000) {
                throw new Exception("Maximum amount is ₦100,000.");
            }

            $finalCost = $amount;

            if ($user['balance'] < $finalCost) {
                throw new Exception("Insufficient balance.");
            }

            $this->pdo->beginTransaction();

            $balance_before = $user['balance'];
            $reference = 'VTU_ELECTRIC_' . time() . generate_random_string(5);
            $description = "{$disco['name']} bill payment ({$meterType})";

            $updateStmt = $this->pdo->prepare("UPDATE users SET balance = balance - ? WHERE id = ? AND balance >= ?");
            $updateStmt->execute([$finalCost, $userId, $finalCost]);

            if ($updateStmt->rowCount() === 0) {
                $this->pdo->rollBack();
                throw new Exception("Insufficient balance.");
            }

            $balStmt = $this->pdo->prepare("SELECT balance FROM users WHERE id = ?");
            $balStmt->execute([$userId]);
            $balance_after = $balStmt->fetchColumn();

            $transStmt = $this->pdo->prepare(
                "INSERT INTO transactions (user_id, type, service, description, reference, amount, balance_before, balance_after, recipient_account, status)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)"
            );
            $transStmt->execute([
                $userId, 'electricity', $disco['name'], $description, $reference,
                $amount, $balance_before, $balance_after, $meterNumber, 'pending'
            ]);
            $transactionId = $this->pdo->lastInsertId();

            $this->pdo->commit();

            $payload = [
                'provider_code' => $this->resolveProviderCode($disco),
                'meter_number' => $meterNumber,
                'meter_type' => $meterType,
                'amount' => $amount,
            ];
            if (!empty($user['phone'])) {
                $payload['phone'] = $user['phone'];
            }

            $headers = ApiHandler::buildProviderHeaders($apiConfig);
            $url = $this->buildApiUrl($apiConfig, '/api/electricity/');

            $response = ApiHandler::post($url, $payload, $headers, true);
            $eval = ApiHandler::evaluatePurchaseResponse($response);

            if ($eval['ok']) {
                $data = $eval['data'] ?? [];
                $token = $this->extractToken($data);
                $units = $this->extractNestedValue($data, ['units', 'Units', 'unit', 'mainTokenUnits']);
                $apiRef = $eval['api_ref'] ?? $reference;

                $suffix = $token ? "Token: $token" : 'API Success';
                if ($units) {
                    $suffix .= " | Units: $units";
                }
                $this->commitTransaction($transactionId, 'successful', $suffix, $apiRef, $data);

                try {
                    $referral = new Referral();
                    $referral->processPurchaseCommission($userId, $amount, 'electricity', $transactionId);
                } catch (Exception $refEx) {
                    error_log("Referral commission failed for electricity purchase: " . $refEx->getMessage());
                }

                $providerMsg = is_array($data) ? ($data['message'] ?? '') : '';
                return [
                    'success' => true,
                    'message' => $providerMsg !== '' ? $providerMsg : 'Electricity payment successful!',
                    'token' => $token,
                    'units' => $units,
                    'reference' => $reference,
                ];
            }

            $this->logEvent('purchase_failed', $eval['message'], [
                'user_id' => $userId,
                'transaction_id' => $transactionId,
                'url' => $url,
                'http_code' => $response['http_code'] ?? null,
                'provider_code' => $payload['provider_code'],
                'meter_number' => $this->maskAccountNumber($meterNumber),
                'amount' => $amount,
                'provider_response' => $this->truncateForLog($response['raw'] ?? null),
            ]);
            throw new Exception($eval['message']);

        } catch (Exception $e) {
            if (isset($transactionId)) {
                try {
                    $this->pdo->beginTransaction();
                    $uStmt = $this->pdo->prepare("UPDATE users SET balance = balance + ? WHERE id = ?");
                    $uStmt->execute([$finalCost, $userId]);
                    $errorSnippet = substr($e->getMessage(), 0, 200);
                    $tStmt = $this->pdo->prepare("UPDATE transactions SET status = 'failed', description = CONCAT(description, ' [Failed: ', ?, ']') WHERE id = ?");
                    $tStmt->execute([$errorSnippet, $transactionId]);
                    $this->pdo->commit();
                } catch (Exception $ex) {
                    error_log("CRITICAL: Refund failed for Electricity Tx ID $transactionId. Error: " . $ex->getMessage());
                }
            } elseif ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }

            $errorMessage = $e->getMessage();
            $userMessage = "Transaction failed. Please try again later.";

            if (strpos($errorMessage, 'Insufficient balance') !== false) {
                $userMessage = "Insufficient balance.";
            } elseif (strpos($errorMessage, 'unavailable') !== false) {
                $userMessage = "Electricity service is currently unavailable. Please try again later.";
            } elseif (strpos($errorMessage, 'Minimum amount') !== false || strpos($errorMessage, 'Maximum amount') !== false || strpos($errorMessage, 'Invalid meter') !== false) {
                $userMessage = $errorMessage;
            } elseif (strpos($errorMessage, 'not configured') !== false || strpos($errorMessage, 'contact support') !== false || strpos($errorMessage, 'temporarily disabled') !== false) {
                $userMessage = $errorMessage;
            }

            return ['success' => false, 'message' => $userMessage];
        }
    }

    /**
     * Resolve electricity API config with clear failure reasons (logged for admin).
     */
    private function resolveApiConfig(): array {
        $stmt = $this->pdo->prepare(
            "SELECT * FROM api_service_configs WHERE service_type = 'electricity' ORDER BY id ASC LIMIT 1"
        );
        $stmt->execute();
        $config = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$config) {
            return [
                'ok' => false,
                'reason' => 'not_configured',
                'message' => 'Electricity billing is not set up yet. Please contact support.',
            ];
        }

        if (($config['status'] ?? '') !== 'active') {
            return [
                'ok' => false,
                'reason' => 'inactive',
                'message' => 'Electricity billing is temporarily disabled. Please try again later or contact support.',
            ];
        }

        if (trim((string) ($config['base_url'] ?? '')) === '') {
            return [
                'ok' => false,
                'reason' => 'missing_base_url',
                'message' => 'Electricity billing is not fully configured yet. Please contact support.',
            ];
        }

        if (trim((string) ($config['api_key'] ?? '')) === '' && !empty($config['provider_id'])) {
            $provStmt = $this->pdo->prepare('SELECT api_key FROM api_providers WHERE id = ? LIMIT 1');
            $provStmt->execute([(int) $config['provider_id']]);
            $providerKey = trim((string) ($provStmt->fetchColumn() ?: ''));
            if ($providerKey !== '') {
                $config['api_key'] = ApiHandler::normalizeApiKey($providerKey);
            }
        }

        $config['api_key'] = ApiHandler::normalizeApiKey($config['api_key'] ?? '');

        if ($config['api_key'] === '') {
            return [
                'ok' => false,
                'reason' => 'missing_api_key',
                'message' => 'Electricity billing is not fully configured yet. Please contact support.',
            ];
        }

        return ['ok' => true, 'config' => $this->prepareApiConfig($config)];
    }

    /**
     * Apply key normalization before outbound provider calls.
     */
    private function prepareApiConfig(array $config): array {
        if (!empty($config['api_key'])) {
            $config['api_key'] = ApiHandler::normalizeApiKey($config['api_key']);
        }
        return $config;
    }

    private function getApiConfig() {
        $resolved = $this->resolveApiConfig();
        return $resolved['ok'] ? $resolved['config'] : false;
    }

    private function buildApiUrl(array $apiConfig, string $defaultPath): string {
        $root = $this->normalizeServiceRoot($apiConfig['base_url'] ?? '');
        $purchasePath = $this->resolvePurchasePath($apiConfig, '/api/electricity/');

        if ($defaultPath === '/api/electricity/verify') {
            return $root . $this->verifyPathFromPurchasePath($purchasePath);
        }

        return $root . $purchasePath;
    }

    /**
     * Base URL must be the provider root (e.g. https://api.example.com).
     * Strip /api/electricity if admin pasted the full service URL into Base URL.
     */
    private function normalizeServiceRoot(string $baseUrl): string {
        $base = rtrim(trim($baseUrl), '/');
        if ($base === '') {
            return '';
        }

        $lower = strtolower($base);
        $stripSuffixes = [
            '/api/electricity/verify',
            '/api/electricity',
        ];

        foreach ($stripSuffixes as $suffix) {
            if (str_ends_with($lower, $suffix)) {
                $base = substr($base, 0, -strlen($suffix));
                $base = rtrim($base, '/');
                $lower = strtolower($base);
            }
        }

        return $base;
    }

    private function resolvePurchasePath(array $apiConfig, string $defaultPath): string {
        $path = trim($apiConfig['endpoint_path'] ?? '');
        if ($path === '') {
            $path = $defaultPath;
        } elseif ($path[0] !== '/') {
            $path = '/' . $path;
        }

        // If endpoint_path is a full URL by mistake, use only its path part.
        if (preg_match('#^https?://#i', $path)) {
            $parts = parse_url($path);
            $path = $parts['path'] ?? $defaultPath;
            if ($path === '' || $path[0] !== '/') {
                $path = '/' . ltrim($path, '/');
            }
        }

        // Provider purchase endpoint is POST /api/electricity/ (trailing slash required).
        if (preg_match('#^/api/electricity/?$#', $path)) {
            $path = '/api/electricity/';
        }

        return $path;
    }

    private function verifyPathFromPurchasePath(string $purchasePath): string {
        $path = rtrim($purchasePath, '/');
        if (str_ends_with($path, '/verify')) {
            return $path;
        }
        return $path . '/verify';
    }

    /**
     * Map DB disco code to provider API provider_code (e.g. ikedc).
     */
    private function resolveProviderCode(array $disco): string {
        $code = strtolower(trim($disco['code'] ?? ''));

        $aliases = [
            'ikeja-electric' => 'ikedc',
            'eko-electric' => 'ekedc',
            'abuja-electric' => 'aedc',
            'kano-electric' => 'kedco',
            'phed' => 'phed',
            'ibadan-electric' => 'ibedc',
            'kaduna-electric' => 'kaedco',
            'jos-electric' => 'jed',
            'enugu-electric' => 'eedc',
            'benin-electric' => 'bedc',
            'yola-electric' => 'yedc',
        ];

        if (isset($aliases[$code])) {
            return $aliases[$code];
        }

        // Already a short code like ikedc, or use as-is
        return $code;
    }

    private function parseVerifyResponse(array $response): array {
        if (empty($response['success'])) {
            $message = $response['message'] ?? 'Verification failed';
            if (stripos($message, 'Connection Error') !== false) {
                $message = 'Could not reach the electricity provider. Please try again shortly.';
            }
            return ['success' => false, 'message' => $message];
        }

        $data = $response['data'] ?? [];
        if (!is_array($data)) {
            return ['success' => false, 'message' => 'Invalid verification response'];
        }

        $inner = (isset($data['data']) && is_array($data['data'])) ? $data['data'] : $data;
        $name = $this->extractNestedValue($data, [
            'customer_name', 'Customer_Name', 'customerName', 'name', 'CustomerName',
        ]);

        if (($data['success'] ?? true) === false) {
            return ['success' => false, 'message' => $data['message'] ?? 'Could not verify meter.'];
        }

        if ($name) {
            return [
                'success' => true,
                'customer_name' => $name,
                'customer_address' => $this->extractNestedValue($data, [
                    'customer_address', 'Customer_Address', 'address', 'customerAddress',
                ]) ?? '',
                'tariff_class' => $this->extractNestedValue($data, [
                    'tariff_class', 'tariff', 'Tariff', 'tariffClass',
                ]),
            ];
        }

        return ['success' => false, 'message' => $data['message'] ?? 'Could not verify meter.'];
    }

    private function extractToken(?array $data): ?string {
        if (!is_array($data)) {
            return null;
        }
        return $this->extractNestedValue($data, [
            'token', 'Token', 'purchased_code', 'mainToken', 'token_code', 'meter_token',
        ]);
    }

    /**
     * Read a value from provider JSON, including nested data/content objects.
     */
    private function extractNestedValue(array $data, array $keys): ?string {
        foreach ($keys as $key) {
            if (!empty($data[$key]) && is_scalar($data[$key])) {
                return (string) $data[$key];
            }
        }

        foreach (['data', 'content', 'result', 'response'] as $nestKey) {
            if (isset($data[$nestKey]) && is_array($data[$nestKey])) {
                $found = $this->extractNestedValue($data[$nestKey], $keys);
                if ($found !== null) {
                    return $found;
                }
            }
        }

        return null;
    }

    private function commitTransaction($id, $status, $description_suffix, $api_ref, $providerData = null) {
        $apiResponseJson = $providerData !== null ? json_encode($providerData) : null;
        $stmt = $this->pdo->prepare(
            "UPDATE transactions SET status = ?, description = CONCAT(description, ' [', ?, ']'), api_reference = ?, api_response = ? WHERE id = ?"
        );
        $stmt->execute([$status, $description_suffix, $api_ref, $apiResponseJson, $id]);
    }

    /**
     * Log electricity events to global PHP log and storage/logs/electricity.log.
     */
    private function logEvent(string $action, string $message, array $context = []): void {
        $entry = [
            'service' => 'electricity',
            'action' => $action,
            'message' => $message,
            'time' => date('c'),
            'context' => $context,
        ];

        $line = '[Electricity] ' . json_encode($entry, JSON_UNESCAPED_SLASHES);
        error_log($line);

        $logDir = dirname(__DIR__) . '/storage/logs';
        if (!is_dir($logDir)) {
            @mkdir($logDir, 0755, true);
        }
        @file_put_contents(
            $logDir . '/electricity.log',
            date('[Y-m-d H:i:s] ') . $line . PHP_EOL,
            FILE_APPEND | LOCK_EX
        );
    }

    private function maskAccountNumber(string $value): string {
        $value = trim($value);
        $len = strlen($value);
        if ($len <= 4) {
            return str_repeat('*', $len);
        }

        return substr($value, 0, 4) . str_repeat('*', max(0, $len - 6)) . substr($value, -2);
    }

    private function truncateForLog(?string $raw, int $max = 500): ?string {
        if ($raw === null || $raw === '') {
            return null;
        }

        $raw = trim($raw);
        if (strlen($raw) <= $max) {
            return $raw;
        }

        return substr($raw, 0, $max) . '...';
    }
}
