<?php
/**
 * Wallet Class
 *
 * Handles logic related to wallet funding, transfers, and balance checks.
 */

// Prevent direct script access
defined('APP_RUNNING') or die('Direct access forbidden');

class Wallet {
    private $pdo;

    public function __construct() {
        $this->pdo = Database::getInstance()->getConnection();
    }

    /**
     * Get the user's virtual account details, creating one if needed.
     */
    public function getVirtualAccount(int $userId) {
        $user = fetch_user_wallet_record($this->pdo, $userId);

        if (!$user) {
            return ['success' => false, 'message' => 'User not found.'];
        }

        $paymentGateway = new PaymentGateway();
        return $paymentGateway->getOrGenerateVirtualAccount($user);
    }

    /**
     * Provision a virtual account after registration (non-blocking for callers).
     */
    public function provisionVirtualAccount(int $userId): array {
        try {
            $result = $this->getVirtualAccount($userId);
            if (empty($result['success'])) {
                error_log('Virtual account provision failed for user ' . $userId . ': ' . ($result['message'] ?? 'unknown'));
            }
            return $result;
        } catch (Throwable $e) {
            error_log('Virtual account provision exception for user ' . $userId . ': ' . $e->getMessage());
            return ['success' => false, 'message' => 'Virtual account provisioning failed.'];
        }
    }
    
    /**
     * Get user's transaction history with pagination.
     *
     * @param int $userId
     * @param int $page
     * @param int $limit
     * @param string|null $filter_status
     * @return array
     */
    public function getTransactionHistory(int $userId, int $page = 1, int $limit = 20, $filter_status = null) {
        $offset = ($page - 1) * $limit;
        
        $sql = "SELECT * FROM transactions WHERE user_id = ?";
        $countSql = "SELECT COUNT(id) FROM transactions WHERE user_id = ?";
        
        $params = [$userId];
        
        if ($filter_status && in_array($filter_status, ['successful', 'pending', 'failed', 'reversed'])) {
            $sql .= " AND status = ?";
            $countSql .= " AND status = ?";
            $params[] = $filter_status;
        }
        
        $sql .= " ORDER BY created_at DESC LIMIT ? OFFSET ?";
        
        try {
            // Get total count for pagination
            $countStmt = $this->pdo->prepare($countSql);
            $countStmt->execute($params);
            $total_records = $countStmt->fetchColumn();
            
            // Add limit and offset to params for main query
            $params[] = $limit;
            $params[] = $offset;

            // Get paginated results
            $stmt = $this->pdo->prepare($sql);
            // PDO expects integer values for LIMIT and OFFSET, so we bind them as such.
            foreach ($params as $key => &$val) {
                 if (is_numeric($val) && $key >= count($params) - 2) { // Target limit and offset
                    $stmt->bindParam($key + 1, $val, PDO::PARAM_INT);
                } else {
                    $stmt->bindParam($key + 1, $val);
                }
            }
            
            $stmt->execute();
            $transactions = $stmt->fetchAll();
            
            return [
                'transactions' => $transactions,
                'total_records' => $total_records,
                'current_page' => $page,
                'total_pages' => ceil($total_records / $limit)
            ];

        } catch (PDOException $e) {
            // Log error
            return ['transactions' => [], 'total_records' => 0, 'current_page' => 1, 'total_pages' => 1];
        }
    }

    /**
     * Get a single transaction by its ID, ensuring it belongs to the user.
     *
     * @param int $transactionId
     * @param int $userId
     * @return mixed Transaction data or false if not found or not owned by user.
     */
    public function getTransactionById(int $transactionId, int $userId) {
        try {
            $stmt = $this->pdo->prepare("SELECT * FROM transactions WHERE id = ? AND user_id = ?");
            $stmt->execute([$transactionId, $userId]);
            return $stmt->fetch();
        } catch (PDOException $e) {
            // Log error
            return false;
        }
    }
}
