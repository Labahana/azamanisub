<?php
/**
 * Airtime Class
 *
 * Handles logic related to airtime purchases.
 */

// Prevent direct script access
defined('APP_RUNNING') or die('Direct access forbidden');

class Airtime {
    private $pdo;

    public function __construct() {
        $this->pdo = Database::getInstance()->getConnection();
    }

    /**
     * Get all active mobile networks.
     *
     * @return array
     */
    public function getNetworks() {
        try {
            $stmt = $this->pdo->query("SELECT id, name, airtime_discount, image_url FROM networks WHERE status = 'active' ORDER BY FIELD(name, 'MTN', 'Airtel', 'Glo', '9mobile'), name ASC");
            return $stmt->fetchAll();
        } catch (PDOException $e) {
            // In a real application, log this error.
            return [];
        }
    }

    /**
     * Process an airtime purchase request.
     *
     * @param int $userId
     * @param int $networkId
     * @param string $phone
     * @param float $amount
     * @return array Result of the purchase attempt.
     */
    public function purchase(int $userId, $networkIdOrName, string $phone, float $amount, bool $isApi = false) {
        try {
            // 0. Pre-flight: Check if provider API is reachable BEFORE debiting user
            $apiStmt = $this->pdo->prepare("SELECT * FROM api_service_configs WHERE service_type = 'airtime' AND status = 'active' LIMIT 1");
            $apiStmt->execute();
            $apiConfig = $apiStmt->fetch();

            if (!$apiConfig) {
                throw new Exception("Service currently unavailable (API Config missing).");
            }

            $pingHeaders = ["Authorization: Token {$apiConfig['api_key']}"];
            if (!ApiHandler::isAvailable(rtrim($apiConfig['base_url'], '/') . '/', $pingHeaders, 5)) {
                throw new Exception("Airtime network is currently unavailable. Please try again in a few minutes.");
            }

            // 1. Fetch User
            $userStmt = $this->pdo->prepare("SELECT * FROM users WHERE id = ?");
            $userStmt->execute([$userId]);
            $user = $userStmt->fetch();

            // 1b. Fetch Network (Support ID or Name)
            if (is_numeric($networkIdOrName)) {
                $networkStmt = $this->pdo->prepare("SELECT * FROM networks WHERE id = ?");
                $networkStmt->execute([$networkIdOrName]);
            } else {
                $networkStmt = $this->pdo->prepare("SELECT * FROM networks WHERE LOWER(name) = ?");
                $networkStmt->execute([strtolower($networkIdOrName)]);
            }
            $network = $networkStmt->fetch();
            
            if (!$user || !$network) {
                throw new Exception("Invalid user or network.");
            }

            $phoneCheck = validate_purchase_phone($phone);
            if (!$phoneCheck['valid']) {
                throw new Exception($phoneCheck['message']);
            }
            $phone = $phoneCheck['normalized'];
            
            // 2. Calculate Cost
            $discountPercentage = (float)($network['airtime_discount'] ?? 0);
            
            $discountAmount = ($amount * $discountPercentage) / 100;
            $finalCost = $amount - $discountAmount;
            
            if ($user['balance'] < $finalCost) {
                throw new Exception("Insufficient balance.");
            }
            
            // 3. Begin Transaction (Debit & Record Pending)
            $this->pdo->beginTransaction();

            $balance_before = $user['balance'];
            $reference = 'VTU_AIRTIME_' . time() . generate_random_string(5);
            $description = "{$network['name']} Airtime purchase for {$phone}";

            // Atomic Debit: Prevents Race Conditions
            $updateStmt = $this->pdo->prepare("UPDATE users SET balance = balance - ? WHERE id = ? AND balance >= ?");
            $updateStmt->execute([$finalCost, $userId, $finalCost]);

            if ($updateStmt->rowCount() === 0) {
                $this->pdo->rollBack();
                throw new Exception("Insufficient balance.");
            }
            
            // Fetch updated balance for accurate logging
            $balStmt = $this->pdo->prepare("SELECT balance FROM users WHERE id = ?");
            $balStmt->execute([$userId]);
            $balance_after = $balStmt->fetchColumn();

            // Record transaction
            $transStmt = $this->pdo->prepare(
                "INSERT INTO transactions (user_id, type, service, description, reference, amount, balance_before, balance_after, discount, recipient_phone, status)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)"
            );
            $transStmt->execute([
                $userId, 'airtime', $network['name'], $description, $reference,
                $amount, $balance_before, $balance_after, $discountAmount, $phone, 'pending'
            ]);
            $transactionId = $this->pdo->lastInsertId();

            $this->pdo->commit();

            // 5. Call API (Rigasa/Standard Style)
            // External API expects network NAMES (MTN, Airtel, Glo, 9mobile) not numeric IDs
            $payload = [
                'network' => $network['name'], // Send network name as expected by API
                'mobile_number' => $phone,
                'amount' => (int)$amount,
                'Ported_number' => false,
                'airtime_type' => 'VTU'
            ];

            // Setup Headers (Token Auth)
            // Note: Content-Type is set by ApiHandler based on isJson flag (default true)
            $headers = [
                "Authorization: Token {$apiConfig['api_key']}"
            ];

            $url = rtrim($apiConfig['base_url'], '/') . '/'; 
            
            // USE JSON (Standard per Reference)
            // Debugging: Log headers
            $debugHeaders = json_encode($headers);
            
            $response = ApiHandler::post($url, $payload, $headers, true);
            $eval = ApiHandler::evaluatePurchaseResponse($response);

            if ($eval['ok']) {
                $apiRef = $eval['api_ref'] ?? $reference;
                $this->commitTransaction($transactionId, 'successful', 'API Success', $apiRef, $eval['data']);

                try {
                    $referral = new Referral();
                    $referral->processPurchaseCommission($userId, $amount, 'airtime', $transactionId);
                } catch (Exception $refEx) {
                    error_log("Referral commission failed for airtime purchase: " . $refEx->getMessage());
                }

                return ['success' => true, 'message' => 'Airtime purchase successful!', 'reference' => $reference];
            }

            $debugInfo = json_encode($eval['data'] ?? ['raw' => $eval['raw'] ?? null]);
            throw new Exception($eval['message'] . " | Debug: " . $debugInfo);

        } catch (Exception $e) {
            // Rollback Logic
            if (isset($transactionId)) {
                 // If transaction was committed (money gone), we must refund
                 try {
                    // Check if transaction exists and is pending (to avoid double refund if logic retries)
                    $this->pdo->beginTransaction();
                    
                    // Credit back
                    $uStmt = $this->pdo->prepare("UPDATE users SET balance = balance + ? WHERE id = ?");
                    $uStmt->execute([$finalCost ?? 0, $userId]);

                    // Mark failed — truncate error message to avoid column overflow
                    $errorSnippet = substr($e->getMessage(), 0, 200);
                    $tStmt = $this->pdo->prepare("UPDATE transactions SET status = 'failed', description = CONCAT(description, ' [Failed: ', ?, ']') WHERE id = ?");
                    $tStmt->execute([$errorSnippet, $transactionId]);
                    
                    $this->pdo->commit();
                 } catch (Exception $ex) {
                     // Log severe error (Refund failed)
                     error_log("CRITICAL: Refund failed for Tx ID $transactionId. Error: " . $ex->getMessage());
                 }
            }
            
            // SECURITY: Log the full technical error but DO NOT show it to the user
            error_log("Airtime Transaction Failed: " . $e->getMessage());

            // Sanitize message for User
            $errorMessage = $e->getMessage();
            $userMessage = "Transaction failed. Please try again later.";
            
            // Allow specific user-friendly errors to pass through (but stripping technical details)
            if (strpos($errorMessage, 'Insufficient balance') !== false) {
                 $userMessage = "Insufficient balance.";
            } elseif (strpos($errorMessage, 'number, not') !== false || strpos($errorMessage, 'valid 11-digit') !== false || strpos($errorMessage, 'Could not detect') !== false) {
                 $userMessage = $errorMessage;
            } elseif (strpos($errorMessage, 'unavailable') !== false) {
                 // Catches both pre-flight ("network unavailable") and config errors ("service unavailable")
                 $userMessage = "Service is currently unavailable. Please try again in a few minutes.";
            }
            
            return ['success' => false, 'message' => $userMessage];
        }
    }

    private function commitTransaction($id, $status, $description_suffix, $api_ref, $providerData = null) {
        $apiResponseJson = $providerData !== null ? json_encode($providerData) : null;
        $stmt = $this->pdo->prepare(
            "UPDATE transactions SET status = ?, description = CONCAT(description, ' [', ?, ']'), api_reference = ?, api_response = ? WHERE id = ?"
        );
        $stmt->execute([$status, $description_suffix, $api_ref, $apiResponseJson, $id]);
    }

    private function getVtpassServiceId($networkName) {
        $map = [
            'mtn' => 'mtn',
            'glo' => 'glo',
            'airtel' => 'airtel',
            '9mobile' => 'etisalat',
            'etisalat' => 'etisalat'
        ];
        return $map[strtolower($networkName)] ?? strtolower($networkName);
    }
}
