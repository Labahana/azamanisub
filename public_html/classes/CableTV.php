<?php
/**
 * CableTV Class
 *
 * Handles logic related to cable TV subscriptions.
 * Provider API:
 *   POST /api/cable/         — purchase
 *   POST /api/cable/verify   — verify smartcard
 */

defined('APP_RUNNING') or die('Direct access forbidden');

class CableTV {
    private $pdo;

    public function __construct() {
        $this->pdo = Database::getInstance()->getConnection();
    }

    public function getProviders() {
        try {
            $this->ensureDefaultProviders();
            $stmt = $this->pdo->query("SELECT id, name FROM cable_providers ORDER BY name ASC");
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log("CableTV getProviders: " . $e->getMessage());
            return [];
        }
    }

    /**
     * Ensure cable_providers table has default networks (dstv, gotv, etc.).
     */
    private function ensureDefaultProviders(): void {
        try {
            $count = (int) $this->pdo->query("SELECT COUNT(*) FROM cable_providers")->fetchColumn();
            if ($count > 0) {
                return;
            }
            $defaults = ['dstv', 'gotv', 'startimes', 'showmax'];
            $stmt = $this->pdo->prepare("INSERT IGNORE INTO cable_providers (name) VALUES (?)");
            foreach ($defaults as $name) {
                $stmt->execute([$name]);
            }
        } catch (PDOException $e) {
            error_log("CableTV ensureDefaultProviders: " . $e->getMessage());
        }
    }

    public function getPlans(int $providerId) {
        try {
            $stmt = $this->pdo->prepare(
                "SELECT id, name, price, api_plan_id FROM cable_plans WHERE status = 'active' AND provider_id = ? ORDER BY price ASC"
            );
            $stmt->execute([$providerId]);
            return $stmt->fetchAll();
        } catch (PDOException $e) {
            return [];
        }
    }

    /**
     * Verify a smartcard number via provider API.
     */
    public function verifySmartcard(int $providerId, string $smartcardNumber) {
        try {
            $smartcardNumber = trim($smartcardNumber);
            if ($smartcardNumber === '' || strlen($smartcardNumber) < 10 || strlen($smartcardNumber) > 20) {
                return ['success' => false, 'message' => 'Smartcard number must be 10–20 characters.'];
            }

            $apiConfig = $this->getApiConfig();
            if (!$apiConfig) {
                return ['success' => false, 'message' => 'Cable TV service is currently unavailable.'];
            }

            $providerStmt = $this->pdo->prepare("SELECT * FROM cable_providers WHERE id = ?");
            $providerStmt->execute([$providerId]);
            $provider = $providerStmt->fetch();

            if (!$provider) {
                return ['success' => false, 'message' => 'Invalid cable provider.'];
            }

            $payload = [
                'smartcard' => $smartcardNumber,
                'provider' => $this->cableProviderLabel($provider['name']),
            ];

            $headers = ["Authorization: Token {$apiConfig['api_key']}"];
            $verifyUrl = $this->buildApiUrl($apiConfig, '/api/cable/verify');
            $response = ApiHandler::post($verifyUrl, $payload, $headers, true);

            $parsed = $this->parseVerifyResponse($response, $smartcardNumber);
            if ($parsed['success']) {
                return $parsed;
            }

            return [
                'success' => false,
                'message' => $parsed['message'] ?? ($response['message'] ?? 'Could not verify smartcard.'),
            ];
        } catch (Exception $e) {
            error_log("CableTV Verify Error: " . $e->getMessage());
            return ['success' => false, 'message' => 'Verification service unavailable.'];
        }
    }

    /**
     * Process a Cable TV subscription payment.
     */
    public function purchase(int $userId, int $planId, string $smartcardNumber, bool $isApi = false) {
        $transactionId = null;
        $finalCost = 0;

        try {
            $smartcardNumber = trim($smartcardNumber);
            if ($smartcardNumber === '' || strlen($smartcardNumber) < 10 || strlen($smartcardNumber) > 20) {
                throw new Exception("Invalid smartcard number. Enter 10–20 characters.");
            }

            $apiConfig = $this->getApiConfig();
            if (!$apiConfig) {
                throw new Exception("Cable TV service is currently unavailable. Please try again later.");
            }

            $pingHeaders = ["Authorization: Token {$apiConfig['api_key']}"];
            if (!ApiHandler::isAvailable(rtrim($apiConfig['base_url'], '/') . '/', $pingHeaders, 5)) {
                throw new Exception("Cable TV network is currently unavailable. Please try again in a few minutes.");
            }

            $userStmt = $this->pdo->prepare("SELECT * FROM users WHERE id = ?");
            $userStmt->execute([$userId]);
            $user = $userStmt->fetch();

            $planStmt = $this->pdo->prepare(
                "SELECT cp.*, prv.name as provider_name
                 FROM cable_plans cp
                 JOIN cable_providers prv ON cp.provider_id = prv.id
                 WHERE cp.id = ?"
            );
            $planStmt->execute([$planId]);
            $plan = $planStmt->fetch();

            if (!$user || !$plan) {
                throw new Exception("Invalid user or cable plan.");
            }

            if (empty($plan['api_plan_id'])) {
                throw new Exception("This cable plan is not configured for API purchase.");
            }

            $isReseller = $isApi && ($user['role'] ?? 'user') === 'reseller';
            $amount = (float)(($isReseller && ($plan['api_price'] ?? 0) > 0) ? $plan['api_price'] : $plan['price']);
            $finalCost = $amount;

            if ($user['balance'] < $finalCost) {
                throw new Exception("Insufficient balance.");
            }

            $this->pdo->beginTransaction();

            $balance_before = $user['balance'];
            $reference = 'VTU_CABLE_' . time() . generate_random_string(5);
            $description = "{$plan['provider_name']} subscription ({$plan['name']})";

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
                $userId, 'cable_tv', $plan['provider_name'], $description, $reference,
                $amount, $balance_before, $balance_after, $smartcardNumber, 'pending'
            ]);
            $transactionId = $this->pdo->lastInsertId();

            $this->pdo->commit();

            $apiPlanId = trim((string) $plan['api_plan_id']);
            $payload = [
                'plan_id' => ctype_digit($apiPlanId) ? (int) $apiPlanId : $apiPlanId,
                'smartcard_number' => $smartcardNumber,
            ];
            if (!empty($user['phone'])) {
                $payload['phone'] = $user['phone'];
            }

            $headers = ["Authorization: Token {$apiConfig['api_key']}"];
            $url = $this->buildApiUrl($apiConfig, '/api/cable/');

            $response = ApiHandler::post($url, $payload, $headers, true);
            $eval = ApiHandler::evaluatePurchaseResponse($response);

            if ($eval['ok']) {
                $apiRef = $eval['api_ref'] ?? $reference;
                $this->commitTransaction($transactionId, 'successful', 'API Success', $apiRef, $eval['data']);

                try {
                    $referral = new Referral();
                    $referral->processPurchaseCommission($userId, $amount, 'cable', $transactionId);
                } catch (Exception $refEx) {
                    error_log("Referral commission failed for cable purchase: " . $refEx->getMessage());
                }

                $providerMsg = is_array($eval['data'] ?? null) ? ($eval['data']['message'] ?? '') : '';
                return [
                    'success' => true,
                    'message' => $providerMsg !== '' ? $providerMsg : 'Cable TV subscription successful!',
                    'reference' => $reference,
                    'amount' => $amount,
                    'balance' => $balance_after,
                ];
            }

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
                    error_log("CRITICAL: Refund failed for Cable Tx ID $transactionId. Error: " . $ex->getMessage());
                }
            } elseif ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }

            $errorMessage = $e->getMessage();
            $userMessage = "Transaction failed. Please try again later.";

            if (strpos($errorMessage, 'Insufficient balance') !== false) {
                $userMessage = "Insufficient balance.";
            } elseif (strpos($errorMessage, 'unavailable') !== false) {
                $userMessage = "Cable TV service is currently unavailable. Please try again later.";
            } elseif (strpos($errorMessage, 'Invalid') !== false || strpos($errorMessage, 'configured') !== false || strpos($errorMessage, 'Smartcard') !== false) {
                $userMessage = $errorMessage;
            } else {
                error_log("CableTV Error: " . $errorMessage);
            }

            return ['success' => false, 'message' => $userMessage];
        }
    }

    private function getApiConfig() {
        $stmt = $this->pdo->prepare("SELECT * FROM api_service_configs WHERE service_type = 'cable_tv' AND status = 'active' LIMIT 1");
        $stmt->execute();
        return $stmt->fetch();
    }

    private function buildApiUrl(array $apiConfig, string $defaultPath): string {
        $root = $this->normalizeServiceRoot($apiConfig['base_url'] ?? '');
        $purchasePath = $this->resolvePurchasePath($apiConfig, '/api/cable/');

        if ($defaultPath === '/api/cable/verify') {
            return $root . $this->verifyPathFromPurchasePath($purchasePath);
        }

        return $root . $purchasePath;
    }

    private function normalizeServiceRoot(string $baseUrl): string {
        $base = rtrim(trim($baseUrl), '/');
        if ($base === '') {
            return '';
        }

        $lower = strtolower($base);
        $stripSuffixes = [
            '/api/cable/verify',
            '/api/cable',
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

        if (preg_match('#^https?://#i', $path)) {
            $parts = parse_url($path);
            $path = $parts['path'] ?? $defaultPath;
            if ($path === '' || $path[0] !== '/') {
                $path = '/' . ltrim($path, '/');
            }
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

    private function cableProviderLabel(string $name): string {
        $map = [
            'dstv' => 'DSTV',
            'gotv' => 'GOTV',
            'startimes' => 'STARTIMES',
            'showmax' => 'SHOWMAX',
        ];
        $key = strtolower(trim($name));
        return $map[$key] ?? strtoupper($name);
    }

    private function parseVerifyResponse(array $response, string $fallbackNumber): array {
        if (empty($response['success'])) {
            return ['success' => false, 'message' => $response['message'] ?? 'Verification failed'];
        }

        $data = $response['data'] ?? [];
        if (!is_array($data)) {
            return ['success' => false, 'message' => 'Invalid verification response'];
        }

        $inner = (isset($data['data']) && is_array($data['data'])) ? $data['data'] : $data;
        $name = $inner['customer_name'] ?? $inner['Customer_Name'] ?? $data['customer_name'] ?? null;

        if (($data['success'] ?? true) === false) {
            return ['success' => false, 'message' => $data['message'] ?? 'Could not verify smartcard.'];
        }

        if ($name) {
            return [
                'success' => true,
                'customer_name' => $name,
                'customer_number' => $inner['customer_number'] ?? $fallbackNumber,
            ];
        }

        return ['success' => false, 'message' => $data['message'] ?? 'Could not verify smartcard.'];
    }

    private function commitTransaction($id, $status, $description_suffix, $api_ref, $providerData = null) {
        $apiResponseJson = $providerData !== null ? json_encode($providerData) : null;
        $stmt = $this->pdo->prepare(
            "UPDATE transactions SET status = ?, description = CONCAT(description, ' [', ?, ']'), api_reference = ?, api_response = ? WHERE id = ?"
        );
        $stmt->execute([$status, $description_suffix, $api_ref, $apiResponseJson, $id]);
    }
}
