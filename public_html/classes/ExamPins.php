<?php
/**
 * ExamPins Class
 *
 * Handles logic related to exam PIN purchases.
 */

// Prevent direct script access
defined('APP_RUNNING') or die('Direct access forbidden');

class ExamPins {
    private $pdo;

    public function __construct() {
        $this->pdo = Database::getInstance()->getConnection();
    }

    /**
     * Get all active exam providers (WAEC, NECO, etc.).
     *
     * @return array
     */
    public function getProviders() {
        try {
            $stmt = $this->pdo->query("SELECT id, name, price FROM exam_providers WHERE status = 'active' ORDER BY name ASC");
            return $stmt->fetchAll();
        } catch (PDOException $e) {
            return [];
        }
    }

    /**
     * Process an Exam PIN purchase.
     *
     * @param int $userId
     * @param int $providerId
     * @param int $quantity
     * @return array
     */
    public function purchase(int $userId, int $providerId, int $quantity, bool $isApi = false) {
        $transactionId = null;
        $finalCost = 0;

        try {
            // 0. Pre-flight: Check if provider API is reachable BEFORE debiting user
            $apiConfig = $this->getApiConfig();
            if (!$apiConfig) {
                throw new Exception("Exam PIN service is currently unavailable. Please try again later.");
            }

            $pingHeaders = ["Authorization: Token {$apiConfig['api_key']}"];
            if (!ApiHandler::isAvailable(rtrim($apiConfig['base_url'], '/') . '/', $pingHeaders, 5)) {
                throw new Exception("Exam PIN network is currently unavailable. Please try again in a few minutes.");
            }

            // 1. Fetch User & Provider
            $userStmt = $this->pdo->prepare("SELECT * FROM users WHERE id = ?");
            $userStmt->execute([$userId]);
            $user = $userStmt->fetch();

            $providerStmt = $this->pdo->prepare("SELECT * FROM exam_providers WHERE id = ?");
            $providerStmt->execute([$providerId]);
            $provider = $providerStmt->fetch();
            
            if (!$user || !$provider) {
                throw new Exception("Invalid user or exam provider.");
            }
            
            // 2. Calculate Cost
            // Use API price only if called via API AND user is reseller
            $isReseller = $isApi && ($user['role'] ?? 'user') === 'reseller';
            $unitPrice = (float)(($isReseller && ($provider['api_price'] ?? 0) > 0) ? $provider['api_price'] : $provider['price']);
            $amount = $unitPrice * $quantity;
            $finalCost = $amount;
            
            if ($user['balance'] < $finalCost) {
                throw new Exception("Insufficient balance.");
            }
            
            // 3. Begin Transaction (Debit & Record Pending)
            $this->pdo->beginTransaction();

            $balance_before = $user['balance'];

            // Atomic Debit: Prevents Race Conditions
            $updateStmt = $this->pdo->prepare("UPDATE users SET balance = balance - ? WHERE id = ? AND balance >= ?");
            $updateStmt->execute([$finalCost, $userId, $finalCost]);

            if ($updateStmt->rowCount() === 0) {
                $this->pdo->rollBack();
                throw new Exception("Insufficient balance.");
            }

            // Fetch actual updated balance
            $balStmt = $this->pdo->prepare("SELECT balance FROM users WHERE id = ?");
            $balStmt->execute([$userId]);
            $balance_after = $balStmt->fetchColumn();

            $reference = 'VTU_EXAM_' . time() . generate_random_string(5);
            $description = "{$provider['name']} Purchase (Qty: {$quantity})";

            $transStmt = $this->pdo->prepare(
                "INSERT INTO transactions (user_id, type, service, description, reference, amount, balance_before, balance_after, status)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)"
            );
            
            $transStmt->execute([
                $userId, 'exam_pin', $provider['name'], $description, $reference,
                $amount, $balance_before, $balance_after, 'pending'
            ]);
            $transactionId = $this->pdo->lastInsertId();

            $this->pdo->commit();

            // 5. Map Provider to API ID
            $examMap = [
                'waec' => 'waec',
                'neco' => 'neco', 
                'nabteb' => 'nabteb',
                'nba' => 'nba'
            ];
            
            $providerLower = strtolower($provider['name']);
            // Try to match partial name if exact match fails
            $apiProviderId = null;
            foreach ($examMap as $key => $val) {
                if (strpos($providerLower, $key) !== false) {
                    $apiProviderId = $val;
                    break;
                }
            }
            $apiProviderId = $apiProviderId ?? $provider['name']; // Fallback to raw name

            // 6. Call External API
            $url = rtrim($apiConfig['base_url'], '/') . '/'; 
            
            $payload = [
                'exam_name' => $apiProviderId,
                'quantity' => $quantity
            ];

            $headers = [
                "Authorization: Token {$apiConfig['api_key']}"
            ];

            $response = ApiHandler::post($url, $payload, $headers, true);
            $eval = ApiHandler::evaluatePurchaseResponse($response);

            if ($eval['ok']) {
                $data = $eval['data'] ?? [];
                $pins = $data['pin'] ?? $data['pins'] ?? $data['purchased_code'] ?? null;

                if (is_array($pins)) {
                    $pins_message = 'Your PIN(s): ' . implode(', ', $pins);
                } elseif (!empty($pins)) {
                    $pins_message = 'Your PIN: ' . $pins;
                } else {
                    $pins_message = 'Purchase confirmed (PIN not in provider response)';
                }

                $apiRef = $eval['api_ref'] ?? $reference;
                $updateTrans = $this->pdo->prepare(
                    "UPDATE transactions SET status = 'successful', description = CONCAT(description, ' [', ?, ']'), api_reference = ?, api_response = ? WHERE id = ?"
                );
                $updateTrans->execute([$pins_message, $apiRef, json_encode($data), $transactionId]);

                try {
                    $referral = new Referral();
                    $referral->processPurchaseCommission($userId, $amount, 'exam', $transactionId);
                } catch (Exception $refEx) {
                    error_log("Referral commission failed for exam PIN purchase: " . $refEx->getMessage());
                }

                return ['success' => true, 'message' => 'Exam PIN purchase successful! ' . $pins_message, 'reference' => $reference];
            }

            $debugInfo = json_encode($eval['data'] ?? ['raw' => $eval['raw'] ?? null]);
            throw new Exception($eval['message'] . " | Debug: " . $debugInfo);

        } catch (Exception $e) {
             // Rollback/Refund Logic
             if (isset($transactionId)) {
                 try {
                     $this->pdo->beginTransaction();
                     
                     // Credit back
                     $uStmt = $this->pdo->prepare("UPDATE users SET balance = balance + ? WHERE id = ?");
                     $uStmt->execute([$finalCost, $userId]);

                     // Mark failed — truncate error message to avoid column overflow
                     $errorSnippet = substr($e->getMessage(), 0, 200);
                     $tStmt = $this->pdo->prepare("UPDATE transactions SET status = 'failed', description = CONCAT(description, ' [Failed: ', ?, ']') WHERE id = ?");
                     $tStmt->execute([$errorSnippet, $transactionId]);
                     
                     $this->pdo->commit();
                 } catch (Exception $ex) {
                     error_log("CRITICAL: Refund failed for Exam Tx ID $transactionId. Error: " . $ex->getMessage());
                 }
             } elseif ($this->pdo->inTransaction()) {
                 $this->pdo->rollBack();
             }
             
             // Sanitize message for User
             $errorMessage = $e->getMessage();
             $userMessage = "Transaction failed. Please try again later.";
             
             if (strpos($errorMessage, 'Insufficient balance') !== false) {
                 $userMessage = "Insufficient balance.";
             } elseif (strpos($errorMessage, 'unavailable') !== false) {
                 $userMessage = "Exam PIN service is currently unavailable. Please try again later.";
             } elseif (strpos($errorMessage, 'Invalid') !== false) {
                 $userMessage = "Invalid exam provider.";
             } else {
                 error_log("ExamPins Error: " . $errorMessage);
             }
             
             return ['success' => false, 'message' => $userMessage];
        }
    }

    /**
     * Get API configuration for exam pins service.
     */
    private function getApiConfig() {
        $stmt = $this->pdo->prepare("SELECT * FROM api_service_configs WHERE service_type = 'exam_pins' AND status = 'active' LIMIT 1");
        $stmt->execute();
        return $stmt->fetch();
    }
}
