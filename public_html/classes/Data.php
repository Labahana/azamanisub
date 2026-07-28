<?php
/**
 * Data Class
 *
 * Handles logic related to data bundle purchases.
 */

// Prevent direct script access
defined('APP_RUNNING') or die('Direct access forbidden');

class Data {
    private $pdo;

    public function __construct() {
        $this->pdo = Database::getInstance()->getConnection();
    }

    /**
     * Get all data plans for a specific network.
     *
     * @param int $networkId
     * @return array
     */
    public function getDataPlans(int $networkId, ?int $planTypeId = null) {
        try {
            $sql = "SELECT id, name, size, plan_type, price, validity FROM data_plans WHERE status = 'active' AND network_id = ?";
            $params = [$networkId];

            if ($planTypeId !== null) {
                // First, get the plan type name to match against
                $typeStmt = $this->pdo->prepare("SELECT name FROM data_plan_types WHERE id = ?");
                $typeStmt->execute([$planTypeId]);
                $typeName = $typeStmt->fetchColumn();
                
                if ($typeName) {
                    // Match by plan_type_id OR by plan_type string (case-insensitive)
                    // Using COLLATE to handle collation mismatch between tables
                    $sql .= " AND (plan_type_id = ? OR LOWER(plan_type COLLATE utf8mb4_general_ci) = LOWER(?))";
                    $params[] = $planTypeId;
                    $params[] = $typeName;
                } else {
                    // Type not found, just filter by plan_type_id
                    $sql .= " AND plan_type_id = ?";
                    $params[] = $planTypeId;
                }
            }

            $sql .= " ORDER BY price ASC";
            $stmt = $this->pdo->prepare($sql);
            $stmt->execute($params);
            return $stmt->fetchAll();
        } catch (PDOException $e) {
            error_log("getDataPlans Error: " . $e->getMessage());
            return [];
        }
    }
    
    /**
     * Get all active mobile networks that have data plans.
     *
     * @return array
     */
    public function getNetworksWithData() {
        try {
            // This query ensures we only get networks that actually have active data plans.
            $stmt = $this->pdo->query("
                SELECT DISTINCT n.id, n.name, n.data_discount, n.image_url 
                FROM networks n
                JOIN data_plans dp ON n.id = dp.network_id
                WHERE n.status = 'active' AND dp.status = 'active'
                ORDER BY FIELD(n.name, 'MTN', 'Airtel', 'Glo', '9mobile'), n.name ASC
            ");
            return $stmt->fetchAll();
        } catch (PDOException $e) {
            return [];
        }
    }


    /**
     * Process a data purchase request.
     *
     * @param int $userId
     * @param int $planId
     * @param string $phone
     * @return array Result of the purchase attempt.
     */
    public function purchase(int $userId, int $planId, string $phone, bool $isApi = false) {
        try {
            // 0. Pre-flight: Check if provider API is reachable BEFORE debiting user
            $apiStmt = $this->pdo->prepare("SELECT * FROM api_service_configs WHERE service_type = 'data' AND status = 'active' LIMIT 1");
            $apiStmt->execute();
            $apiConfig = $apiStmt->fetch();

            if (!$apiConfig) {
                throw new Exception("Data service is currently unavailable. Please try again later.");
            }

            $pingHeaders = ["Authorization: Token {$apiConfig['api_key']}"];
            if (!ApiHandler::isAvailable($apiConfig['base_url'], $pingHeaders, 5)) {
                throw new Exception("Data network is currently unavailable. Please try again in a few minutes.");
            }

            // 1. Fetch Plan & User
            $userStmt = $this->pdo->prepare("SELECT * FROM users WHERE id = ?");
            $userStmt->execute([$userId]);
            $user = $userStmt->fetch();

            $planStmt = $this->pdo->prepare(
                "SELECT dp.*, n.name as network_name, n.data_discount 
                 FROM data_plans dp
                 JOIN networks n ON dp.network_id = n.id
                 WHERE dp.id = ?"
            );
            $planStmt->execute([$planId]);
            $plan = $planStmt->fetch();
            
            if (!$user || !$plan) {
                throw new Exception("Invalid user or data plan.");
            }

            $phoneCheck = validate_purchase_phone($phone);
            if (!$phoneCheck['valid']) {
                throw new Exception($phoneCheck['message']);
            }
            $phone = $phoneCheck['normalized'];

            // 2. Calculate Cost
            // Use API price only if called via API AND user is reseller
            $isReseller = $isApi && ($user['role'] ?? 'user') === 'reseller';
            $amount = (float)(($isReseller && ($plan['api_price'] ?? 0) > 0) ? $plan['api_price'] : $plan['price']);
            $discountAmount = 0;
            $finalCost = $amount;
            
            if ($user['balance'] < $finalCost) {
                throw new Exception("Insufficient balance.");
            }

            // 3. Begin Transaction (Debit & Record Pending)
            $this->pdo->beginTransaction();

            $balance_before = $user['balance']; // Note: This might be slightly stale but acceptable for logging
            $reference = 'VTU_DATA_' . time() . generate_random_string(5);
            $description = "{$plan['network_name']} Data ({$plan['name']}) purchase for {$phone}";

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

            // Record transaction (Pending)
            $transStmt = $this->pdo->prepare(
                "INSERT INTO transactions (user_id, type, service, description, reference, amount, balance_before, balance_after, discount, recipient_phone, status)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)"
            );
            $transStmt->execute([
                $userId, 'data', $plan['network_name'], $description, $reference,
                $amount, $balance_before, $balance_after, $discountAmount, $phone, 'pending'
            ]);
            $transactionId = $this->pdo->lastInsertId();

            $this->pdo->commit();

            // 5. Map Network to Standard IDs (MTN=1, Glo=2, 9mobile=3, Airtel=4)
            $networkMap = [
                'mtn' => 1, 'glo' => 2, '9mobile' => 3, 'airtel' => 4,
                'etisalat' => 3 
            ];
            $networkNameLower = strtolower($plan['network_name']);
            $apiNetworkId = $networkMap[$networkNameLower] ?? null;

            if (!$apiNetworkId) {
                 throw new Exception("Unsupported network for API: {$plan['network_name']}");
            }

            // 6. Call External API
            $payload = [
                'network' => $apiNetworkId,
                'mobile_number' => $phone,
                'plan' => $plan['api_plan_id'], // Assuming api_plan_id matches the provider's plan ID
                'Ported_number' => false
            ];

            $headers = [
                "Authorization: Token {$apiConfig['api_key']}" // Treating 'api_key' as the Token field
            ];

            // Use Base URL from config
            $url = $apiConfig['base_url'] . $apiConfig['endpoint_path']; 

            // User example endpoint: https://rigasasub.com.ng/api/data/
            // If base_url is set to that, we use it directly.

            $response = ApiHandler::post($url, $payload, $headers);
            $eval = ApiHandler::evaluatePurchaseResponse($response);

            if ($eval['ok']) {
                $apiRef = $eval['api_ref'] ?? $reference;
                $apiResponseJson = json_encode($eval['data'] ?? []);
                $updateTrans = $this->pdo->prepare(
                    "UPDATE transactions SET status = 'successful', api_reference = ?, api_response = ? WHERE id = ?"
                );
                $updateTrans->execute([$apiRef, $apiResponseJson, $transactionId]);

                try {
                    $referral = new Referral();
                    $referral->processPurchaseCommission($userId, $amount, 'data', $transactionId);
                } catch (Exception $refEx) {
                    error_log("Referral commission failed for data purchase: " . $refEx->getMessage());
                }

                return ['success' => true, 'message' => 'Data purchase successful!', 'reference' => $reference];
            }

            $errorMsg = $eval['message'];
            $this->pdo->beginTransaction();
            $refundUpdate = $this->pdo->prepare("UPDATE users SET balance = balance + ? WHERE id = ?");
            $refundUpdate->execute([$finalCost, $userId]);
            $failTrans = $this->pdo->prepare(
                "UPDATE transactions SET status = 'failed', description = CONCAT(description, ' [Failed: ', ?, ']'), api_response = ? WHERE id = ?"
            );
            $failTrans->execute([
                substr($errorMsg, 0, 200),
                json_encode($eval['data'] ?? ['raw' => $eval['raw'] ?? null]),
                $transactionId,
            ]);
            $this->pdo->commit();

            return ['success' => false, 'message' => "Purchase Failed: $errorMsg"];

        } catch (Exception $e) {
            // If error occurs before Step 3 commit, rollout. 
            // If after, we handled refund in Step 7.
            // But if crash happens between 3 and 4? User is debited but generic error catch.
            // We need to check if transactionId exists and is pending, then refund.
            
            if (isset($transactionId) && $this->pdo->inTransaction() === false) {
                 // We committed the debit, but crashed before API/Refund logic (e.g. timeout or weird logic error)
                 // Need to refund here
                 try {
                    $this->pdo->beginTransaction();
                    $uStmt = $this->pdo->prepare("UPDATE users SET balance = balance + ? WHERE id = ?");
                    $uStmt->execute([$finalCost, $userId]);
                    
                    // Log FULL error to Admin (truncated to avoid column overflow)
                    $tStmt = $this->pdo->prepare("UPDATE transactions SET status = 'failed', description = CONCAT(description, ' [Failed: ', ?, ']') WHERE id = ?");
                    $tStmt->execute([substr($e->getMessage(), 0, 200), $transactionId]);
                    
                    $this->pdo->commit();
                 } catch (Exception $ex) {
                     // Log critical failure
                     error_log("Refund failed for Data Purchase Tx ID $transactionId. " . $ex->getMessage());
                 }
            } elseif ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            
            // Sanitize message for User
            $errorMessage = $e->getMessage();
            $userMessage = "Transaction failed. Please try again later.";
            
            // Allow specific user-friendly errors to pass through
            if (strpos($errorMessage, 'Insufficient balance') !== false) {
                $userMessage = "Insufficient balance.";
            } elseif (strpos($errorMessage, 'number, not') !== false || strpos($errorMessage, 'valid 11-digit') !== false || strpos($errorMessage, 'Could not detect') !== false) {
                $userMessage = $errorMessage;
            } elseif (strpos($errorMessage, 'unavailable') !== false) {
                $userMessage = "Data service is currently unavailable. Please try again later.";
            } elseif (strpos($errorMessage, 'Invalid') !== false) {
                $parts = explode('|', $errorMessage);
                $userMessage = trim($parts[0]);
            }
            
            return ['success' => false, 'message' => $userMessage];
        }
    }
}
