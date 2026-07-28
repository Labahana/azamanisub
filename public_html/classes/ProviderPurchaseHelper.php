<?php
/**
 * Shared automated purchase flow for Smile / Alpha / Kirani upstream providers.
 */

defined('APP_RUNNING') or die('Direct access forbidden');

class ProviderPurchaseHelper {

    /**
     * Run debit → provider POST → success/refund flow.
     *
     * @param array $ctx Keys: pdo, service_type, service_label, transaction_type, log_file,
     *                   default_endpoint, endpoint_strip_suffixes, user_id, plan, number,
     *                   is_api, build_payload (callable), validate_config (callable|null)
     */
    public static function execute(array $ctx): array {
        $pdo = $ctx['pdo'];
        $serviceType = $ctx['service_type'];
        $serviceLabel = $ctx['service_label'];
        $transactionType = $ctx['transaction_type'];
        $logFile = $ctx['log_file'];
        $userId = (int) $ctx['user_id'];
        $plan = $ctx['plan'];
        $number = $ctx['number'];
        $isApi = (bool) ($ctx['is_api'] ?? false);
        $buildPayload = $ctx['build_payload'];
        $defaultEndpoint = $ctx['default_endpoint'];
        $stripSuffixes = $ctx['endpoint_strip_suffixes'] ?? [];

        $transactionId = null;
        $finalCost = 0;
        $url = null;

        try {
            $apiConfig = self::getApiConfig($pdo, $serviceType);
            if (!$apiConfig) {
                self::log($logFile, $serviceType, 'purchase_blocked', 'No active API configuration', [
                    'user_id' => $userId,
                    'reason' => 'missing_config',
                ]);
                throw new Exception("{$serviceLabel} is currently unavailable. Please try again later.");
            }

            if (empty($apiConfig['api_key'])) {
                self::log($logFile, $serviceType, 'purchase_blocked', 'API key is missing', [
                    'user_id' => $userId,
                    'reason' => 'missing_api_key',
                ]);
                throw new Exception("{$serviceLabel} is currently unavailable. Please try again later.");
            }

            if (!empty($ctx['validate_config']) && is_callable($ctx['validate_config'])) {
                $ctx['validate_config']($apiConfig);
            }

            $headers = ApiHandler::buildProviderHeaders(array_merge($apiConfig, ['auth_scheme' => 'bearer']));
            $serviceRoot = self::normalizeServiceRoot($apiConfig['base_url'] ?? '', $stripSuffixes);
            if ($serviceRoot === '') {
                throw new Exception("{$serviceLabel} is currently unavailable. Please try again later.");
            }

            if (!ApiHandler::isAvailable($serviceRoot . '/', $headers, 5)) {
                throw new Exception("{$serviceLabel} network is currently unavailable. Please try again in a few minutes.");
            }

            $userStmt = $pdo->prepare('SELECT * FROM users WHERE id = ?');
            $userStmt->execute([$userId]);
            $user = $userStmt->fetch();

            if (!$user || !$plan) {
                throw new Exception('Invalid user or plan.');
            }

            $isReseller = $isApi && ($user['role'] ?? 'user') === 'reseller';
            $amount = (float) (($isReseller && ($plan['api_price'] ?? 0) > 0) ? $plan['api_price'] : $plan['price']);
            $finalCost = $amount;

            if ($user['balance'] < $finalCost) {
                throw new Exception('Insufficient balance.');
            }

            $pdo->beginTransaction();

            $balanceBefore = $user['balance'];
            $reference = 'VTU_' . strtoupper($transactionType) . '_' . time() . generate_random_string(5);
            $description = "{$serviceLabel} ({$plan['name']} - {$plan['data_amount']}) for {$number}";

            $updateStmt = $pdo->prepare('UPDATE users SET balance = balance - ? WHERE id = ? AND balance >= ?');
            $updateStmt->execute([$finalCost, $userId, $finalCost]);

            if ($updateStmt->rowCount() === 0) {
                $pdo->rollBack();
                throw new Exception('Insufficient balance.');
            }

            $balStmt = $pdo->prepare('SELECT balance FROM users WHERE id = ?');
            $balStmt->execute([$userId]);
            $balanceAfter = $balStmt->fetchColumn();

            $transStmt = $pdo->prepare(
                'INSERT INTO transactions (user_id, type, service, description, reference, amount, balance_before, balance_after, recipient_phone, status)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
            );
            $transStmt->execute([
                $userId, $transactionType, $serviceLabel, $description, $reference,
                $amount, $balanceBefore, $balanceAfter, $number, 'pending',
            ]);
            $transactionId = $pdo->lastInsertId();
            $pdo->commit();

            $payload = $buildPayload($plan, $number, $apiConfig);
            $url = self::buildApiUrl($apiConfig, $serviceRoot, $defaultEndpoint);

            self::log($logFile, $serviceType, 'purchase_request', 'Sending purchase to provider', [
                'user_id' => $userId,
                'transaction_id' => $transactionId,
                'reference' => $reference,
                'url' => $url,
                'payload' => self::maskPayload($payload),
            ]);

            $response = ApiHandler::post($url, $payload, $headers);
            $eval = ApiHandler::evaluatePurchaseResponse($response);

            self::log($logFile, $serviceType, 'purchase_response_eval', 'Provider response evaluated', [
                'user_id' => $userId,
                'transaction_id' => $transactionId,
                'reference' => $reference,
                'http_code' => $response['http_code'] ?? null,
                'eval_ok' => $eval['ok'] ?? false,
                'envelope_status' => $eval['envelope_status'] ?? null,
                'transaction_status' => $eval['transaction_status'] ?? null,
                'provider_status' => $eval['provider_status'] ?? null,
                'eval_message' => $eval['message'] ?? '',
            ]);

            if ($eval['ok']) {
                $apiRef = $eval['api_ref'] ?? $reference;
                $updateTrans = $pdo->prepare(
                    "UPDATE transactions SET status = 'successful', api_reference = ?, api_response = ? WHERE id = ?"
                );
                $updateTrans->execute([$apiRef, json_encode($eval['data'] ?? []), $transactionId]);

                try {
                    $referral = new Referral();
                    $referral->processPurchaseCommission($userId, $amount, $transactionType, $transactionId);
                } catch (Exception $refEx) {
                    self::log($logFile, $serviceType, 'referral_failed', $refEx->getMessage(), [
                        'transaction_id' => $transactionId,
                    ]);
                }

                $providerMsg = is_array($eval['data'] ?? null) ? ($eval['data']['message'] ?? $eval['data']['msg'] ?? '') : '';
                $message = $providerMsg !== '' ? $providerMsg : "{$serviceLabel} purchase successful!";

                return [
                    'success' => true,
                    'message' => $message,
                    'reference' => $reference,
                    'status' => 'successful',
                    'amount' => $amount,
                ];
            }

            $errorMsg = $eval['message'];
            self::log($logFile, $serviceType, 'purchase_failed', $errorMsg, [
                'user_id' => $userId,
                'transaction_id' => $transactionId,
                'reference' => $reference,
                'envelope_status' => $eval['envelope_status'] ?? null,
                'transaction_status' => $eval['transaction_status'] ?? null,
            ]);
            self::refundFailed($pdo, $userId, $finalCost, $transactionId, $errorMsg, $eval);

            return ['success' => false, 'message' => "Purchase Failed: {$errorMsg}", 'reference' => $reference];

        } catch (Exception $e) {
            if ($transactionId && !$pdo->inTransaction()) {
                try {
                    self::refundFailed($pdo, $userId, $finalCost, $transactionId, $e->getMessage(), ['data' => null]);
                } catch (Exception $ex) {
                    self::log($logFile, $serviceType, 'refund_failed', $ex->getMessage(), [
                        'transaction_id' => $transactionId,
                    ]);
                }
            } elseif ($pdo->inTransaction()) {
                $pdo->rollBack();
            }

            self::log($logFile, $serviceType, 'purchase_exception', $e->getMessage(), [
                'user_id' => $userId,
                'transaction_id' => $transactionId,
                'url' => $url,
            ]);

            $userMessage = 'Transaction failed. Please try again later.';
            $msg = $e->getMessage();
            if (strpos($msg, 'Insufficient balance') !== false) {
                $userMessage = 'Insufficient balance.';
            } elseif (preg_match('/Invalid|required|configured|unavailable/i', $msg)) {
                $userMessage = $msg;
            }

            return ['success' => false, 'message' => $userMessage];
        }
    }

    public static function getApiConfig(PDO $pdo, string $serviceType): ?array {
        $stmt = $pdo->prepare(
            "SELECT * FROM api_service_configs WHERE service_type = ? AND status = 'active' LIMIT 1"
        );
        $stmt->execute([$serviceType]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public static function normalizeServiceRoot(string $baseUrl, array $stripSuffixes = []): string {
        $base = rtrim(trim($baseUrl), '/');
        if ($base === '') {
            return '';
        }

        $lower = strtolower($base);
        foreach ($stripSuffixes as $suffix) {
            $suffixLower = strtolower($suffix);
            if (str_ends_with($lower, $suffixLower)) {
                $base = substr($base, 0, -strlen($suffix));
                $base = rtrim($base, '/');
                $lower = strtolower($base);
            }
        }

        return $base;
    }

    public static function buildApiUrl(array $apiConfig, string $serviceRoot, string $defaultPath): string {
        $path = trim($apiConfig['endpoint_path'] ?? '');
        if ($path === '') {
            $path = $defaultPath;
        } elseif ($path[0] !== '/') {
            $path = '/' . $path;
        }

        if (preg_match('#^https?://#i', $path)) {
            $parts = parse_url($path);
            $path = $parts['path'] ?? $defaultPath;
            if ($path === '' || $path[0] !== '/') {
                $path = '/' . ltrim($path, '/');
            }
        }

        return $serviceRoot . $path;
    }

    /** Nigerian local format: 0XXXXXXXXXX (11 digits) */
    public static function normalizeLocalNumber(string $input): string {
        $digits = preg_replace('/[^0-9]/', '', trim($input));

        if (strlen($digits) === 13 && str_starts_with($digits, '234')) {
            return '0' . substr($digits, 3);
        }
        if (strlen($digits) === 10) {
            return '0' . $digits;
        }
        if (strlen($digits) === 11 && $digits[0] === '0') {
            return $digits;
        }

        return $digits;
    }

    /** Ten-digit local part without leading 0 (legacy helpers). Alpha/Kirani upstream use normalizeLocalNumber. */
    public static function normalizeTenDigitNumber(string $input): string {
        $digits = preg_replace('/[^0-9]/', '', trim($input));

        if (strlen($digits) === 13 && str_starts_with($digits, '234')) {
            $digits = substr($digits, 3);
        }
        if (strlen($digits) === 11 && $digits[0] === '0') {
            $digits = substr($digits, 1);
        }

        return $digits;
    }

    public static function normalizeAccountType(string $accountType): string {
        $value = strtolower(trim($accountType));
        if (in_array($value, ['account', 'account_number', 'accountnumber'], true)) {
            return 'account_number';
        }
        return 'phone_number';
    }

    private static function refundFailed(PDO $pdo, int $userId, float $amount, int $transactionId, string $errorMsg, array $eval): void {
        $pdo->beginTransaction();
        $refundUpdate = $pdo->prepare('UPDATE users SET balance = balance + ? WHERE id = ?');
        $refundUpdate->execute([$amount, $userId]);
        $failTrans = $pdo->prepare(
            "UPDATE transactions SET status = 'failed', description = CONCAT(description, ' [Failed: ', ?, ']'), api_response = ? WHERE id = ?"
        );
        $failTrans->execute([
            substr($errorMsg, 0, 200),
            json_encode($eval['data'] ?? ['raw' => $eval['raw'] ?? null]),
            $transactionId,
        ]);
        $pdo->commit();
    }

    private static function maskPayload(array $payload): array {
        $masked = $payload;
        if (isset($masked['number'])) {
            $n = (string) $masked['number'];
            $masked['number'] = strlen($n) > 4
                ? substr($n, 0, 4) . str_repeat('*', max(0, strlen($n) - 6)) . substr($n, -2)
                : '****';
        }
        return $masked;
    }

    public static function log(string $logFile, string $service, string $action, string $message, array $context = []): void {
        $entry = [
            'service' => $service,
            'action' => $action,
            'message' => $message,
            'time' => date('c'),
            'context' => $context,
        ];

        $line = '[' . ucfirst($service) . '] ' . json_encode($entry, JSON_UNESCAPED_SLASHES);
        error_log($line);

        $logDir = dirname(__DIR__) . '/storage/logs';
        if (!is_dir($logDir)) {
            @mkdir($logDir, 0755, true);
        }
        @file_put_contents(
            $logDir . '/' . $logFile,
            date('[Y-m-d H:i:s] ') . $line . PHP_EOL,
            FILE_APPEND | LOCK_EX
        );
    }
}
