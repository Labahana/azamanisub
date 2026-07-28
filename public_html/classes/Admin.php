<?php
/**
 * Admin Class
 *
 * Handles logic for the admin dashboard.
 */

// Prevent direct script access
defined('APP_RUNNING') or die('Direct access forbidden');

class Admin {
    private $pdo;

    public function __construct() {
        $this->pdo = Database::getInstance()->getConnection();
    }

    /**
     * Get all users with pagination and optional search.
     *
     * @param int $page
     * @param int $limit
     * @param string $search Optional search term (matches name, phone, email)
     * @return array
     */
    public function getAllUsers(int $page = 1, int $limit = 20, string $search = '') {
        $offset = ($page - 1) * $limit;
        
        try {
            $where = '';
            $params = [];

            if ($search !== '') {
                $where = " WHERE first_name LIKE :s1 OR last_name LIKE :s2 OR phone LIKE :s3 OR email LIKE :s4 OR CONCAT(first_name, ' ', last_name) LIKE :s5";
                $term = '%' . $search . '%';
                $params = [':s1' => $term, ':s2' => $term, ':s3' => $term, ':s4' => $term, ':s5' => $term];
            }

            $countStmt = $this->pdo->prepare("SELECT COUNT(id) FROM users" . $where);
            $countStmt->execute($params);
            $total_records = $countStmt->fetchColumn();
            
            $sql = "SELECT id, first_name, last_name, phone, email, balance, status, created_at FROM users" . $where . " ORDER BY created_at DESC LIMIT :limit OFFSET :offset";
            $stmt = $this->pdo->prepare($sql);
            foreach ($params as $key => $val) {
                $stmt->bindValue($key, $val);
            }
            $stmt->bindParam(':limit', $limit, PDO::PARAM_INT);
            $stmt->bindParam(':offset', $offset, PDO::PARAM_INT);
            $stmt->execute();
            $users = $stmt->fetchAll();
            
            return [
                'users' => $users,
                'total_records' => $total_records,
                'current_page' => $page,
                'total_pages' => max(1, ceil($total_records / $limit))
            ];

        } catch (PDOException $e) {
            return ['users' => [], 'total_records' => 0, 'current_page' => 1, 'total_pages' => 1];
        }
    }

    /**
     * Get user by ID.
     * @param int $id
     * @return array|false
     */
    public function getUserById($id) {
        $stmt = $this->pdo->prepare("SELECT * FROM users WHERE id = ?");
        $stmt->execute([$id]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    /**
     * Credit a user's wallet.
     * @param int $user_id
     * @param float $amount
     * @param string $description
     * @return bool
     */
    public function creditUser($user_id, $amount, $description = 'Admin Credit') {
        try {
            $this->pdo->beginTransaction();

            // 1. Get current balance BEFORE updating
            $user = $this->getUserById($user_id);
            $balance_before = $user['balance'];
            $new_balance = $balance_before + $amount;

            // 2. Update Balance
            $stmt = $this->pdo->prepare("UPDATE users SET balance = balance + ? WHERE id = ?");
            $stmt->execute([$amount, $user_id]);

            // 3. Log Transaction
            $ref = 'ADM-CR-' . time() . '-' . rand(100, 999);
            $sql = "INSERT INTO transactions (user_id, type, service, description, reference, amount, balance_before, balance_after, status) VALUES (?, 'credit', 'wallet', ?, ?, ?, ?, ?, 'successful')";
            $stmt = $this->pdo->prepare($sql);
            $stmt->execute([$user_id, $description, $ref, $amount, $balance_before, $new_balance]);

            $this->pdo->commit();
            $this->logActivity("Credited user #{$user_id} with ₦{$amount}: {$description}");
            return true;
        } catch (Exception $e) {
            $this->pdo->rollBack();
            return false;
        }
    }

    /**
     * Debit a user's wallet.
     * @param int $user_id
     * @param float $amount
     * @param string $description
     * @return bool
     */
    public function debitUser($user_id, $amount, $description = 'Admin Debit') {
        try {
            $this->pdo->beginTransaction();

            // 1. Get current balance BEFORE updating
            $user = $this->getUserById($user_id);
            $balance_before = $user['balance'];
            $new_balance = $balance_before - $amount;

            // 2. Update Balance
            $stmt = $this->pdo->prepare("UPDATE users SET balance = balance - ? WHERE id = ?");
            $stmt->execute([$amount, $user_id]);

            // 3. Log Transaction
            $ref = 'ADM-DB-' . time() . '-' . rand(100, 999);
            $sql = "INSERT INTO transactions (user_id, type, service, description, reference, amount, balance_before, balance_after, status) VALUES (?, 'debit', 'wallet', ?, ?, ?, ?, ?, 'successful')";
            $stmt = $this->pdo->prepare($sql);
            $stmt->execute([$user_id, $description, $ref, $amount, $balance_before, $new_balance]);

            $this->pdo->commit();
            $this->logActivity("Debited user #{$user_id} ₦{$amount}: {$description}");
            return true;
        } catch (Exception $e) {
            $this->pdo->rollBack();
            return false;
        }
    }

    /**
     * Update user status (active/suspended).
     * @param int $user_id
     * @param string $status
     * @return bool
     */
    public function updateUserStatus($user_id, $status) {
        $stmt = $this->pdo->prepare("UPDATE users SET status = ? WHERE id = ?");
        return $stmt->execute([$status, $user_id]);
    }
    public function getSettings() {
        $settings = [];
        try {
            $stmt = $this->pdo->query("SELECT name, value FROM settings");
            while ($row = $stmt->fetch()) {
                $settings[$row['name']] = $row['value'];
            }
        } catch (PDOException $e) {
            // log error
        }
        return $settings;
    }

    /**
     * Update site settings.
     * @param array $settings
     * @return bool
     */
    public function updateSettings(array $settings) {
        try {
            $this->pdo->beginTransaction();
            $stmt = $this->pdo->prepare("UPDATE settings SET value = :value WHERE name = :name");
            foreach ($settings as $name => $value) {
                $stmt->execute([':name' => $name, ':value' => $value]);
            }
            $this->pdo->commit();

            $this->logActivity('Updated general site settings.');

            return true;
        } catch (PDOException $e) {
            $this->pdo->rollBack();
            return false;
        }
    }

    private function logActivity($action) {
        $adminId = $_SESSION['admin_id'] ?? null;
        if (!$adminId) {
            return;
        }
        try {
            $sql = "INSERT INTO admin_activity_log (admin_id, action, ip_address, user_agent) VALUES (?, ?, ?, ?)";
            $stmt = $this->pdo->prepare($sql);
            $stmt->execute([
                $adminId,
                $action,
                $_SERVER['REMOTE_ADDR'] ?? 'UNKNOWN',
                $_SERVER['HTTP_USER_AGENT'] ?? 'UNKNOWN'
            ]);
        } catch (PDOException $e) {
            error_log("Failed to log admin activity: " . $e->getMessage());
        }
    }

    /** Manual internet order types — all services are API-automated. */
    public static function manualOrderTypes(): array {
        return [];
    }

    /**
     * Count pending manual internet orders.
     */
    public function getPendingManualOrderCount(): int {
        $types = self::manualOrderTypes();
        $placeholders = implode(',', array_fill(0, count($types), '?'));
        $sql = "SELECT COUNT(id) FROM transactions WHERE status = 'pending' AND type IN ($placeholders)";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($types);
        return (int) $stmt->fetchColumn();
    }

    /**
     * List pending Alpha / Kirani orders for admin fulfillment.
     */
    public function getPendingManualOrders(?string $serviceFilter = null): array {
        $types = self::manualOrderTypes();
        $params = $types;

        $sql = "SELECT t.*, u.first_name, u.last_name, u.phone AS user_phone, u.email AS user_email
                FROM transactions t
                JOIN users u ON t.user_id = u.id
                WHERE t.status = 'pending' AND t.type IN (" . implode(',', array_fill(0, count($types), '?')) . ")";

        if ($serviceFilter && in_array($serviceFilter, $types, true)) {
            $sql .= " AND t.type = ?";
            $params[] = $serviceFilter;
        }

        $sql .= " ORDER BY t.created_at ASC";

        try {
            $stmt = $this->pdo->prepare($sql);
            $stmt->execute($params);
            $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

            foreach ($rows as &$row) {
                $meta = json_decode($row['api_response'] ?? '', true);
                $row['order_meta'] = is_array($meta) ? $meta : [];
            }
            unset($row);

            return $rows;
        } catch (PDOException $e) {
            error_log("getPendingManualOrders: " . $e->getMessage());
            return [];
        }
    }

    /**
     * Mark a pending manual order as successful (admin fulfilled offline).
     */
    public function completeManualOrder(int $transactionId, string $adminNote = ''): array {
        $order = $this->getManualOrderForAction($transactionId);
        if (!$order['ok']) {
            return ['success' => false, 'message' => $order['message']];
        }

        $txn = $order['transaction'];
        $noteSuffix = $adminNote !== '' ? " [Admin note: " . substr($adminNote, 0, 150) . "]" : '';

        try {
            $this->pdo->beginTransaction();

            $stmt = $this->pdo->prepare(
                "UPDATE transactions SET status = 'successful',
                 description = CONCAT(description, ' [Completed by admin]', ?),
                 updated_at = NOW()
                 WHERE id = ? AND status = 'pending'"
            );
            $stmt->execute([$noteSuffix, $transactionId]);

            if ($stmt->rowCount() === 0) {
                $this->pdo->rollBack();
                return ['success' => false, 'message' => 'Order was already processed.'];
            }

            $this->pdo->commit();

            try {
                $referral = new Referral();
                $referral->processPurchaseCommission(
                    (int) $txn['user_id'],
                    (float) $txn['amount'],
                    $txn['type'],
                    $transactionId
                );
            } catch (Exception $refEx) {
                error_log("Referral commission on manual complete #{$transactionId}: " . $refEx->getMessage());
            }

            $this->logActivity("Marked manual order #{$transactionId} ({$txn['type']}) as SUCCESS. Ref: {$txn['reference']}");

            return [
                'success' => true,
                'message' => 'Order marked as successful.',
                'reference' => $txn['reference'],
            ];
        } catch (PDOException $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            error_log("completeManualOrder: " . $e->getMessage());
            return ['success' => false, 'message' => 'Could not update order. Please try again.'];
        }
    }

    /**
     * Mark a pending manual order as failed and refund the user.
     */
    public function failAndRefundManualOrder(int $transactionId, string $adminNote = ''): array {
        $order = $this->getManualOrderForAction($transactionId);
        if (!$order['ok']) {
            return ['success' => false, 'message' => $order['message']];
        }

        $txn = $order['transaction'];
        $amount = (float) $txn['amount'];
        $userId = (int) $txn['user_id'];
        $noteSuffix = $adminNote !== '' ? " [Admin note: " . substr($adminNote, 0, 150) . "]" : '';

        try {
            $this->pdo->beginTransaction();

            $refundStmt = $this->pdo->prepare("UPDATE users SET balance = balance + ? WHERE id = ?");
            $refundStmt->execute([$amount, $userId]);

            $failStmt = $this->pdo->prepare(
                "UPDATE transactions SET status = 'failed',
                 description = CONCAT(description, ' [Failed by admin — refunded]', ?),
                 updated_at = NOW()
                 WHERE id = ? AND status = 'pending'"
            );
            $failStmt->execute([$noteSuffix, $transactionId]);

            if ($failStmt->rowCount() === 0) {
                $this->pdo->rollBack();
                return ['success' => false, 'message' => 'Order was already processed.'];
            }

            $this->pdo->commit();

            $this->logActivity("Marked manual order #{$transactionId} ({$txn['type']}) as FAILED and refunded ₦{$amount}. Ref: {$txn['reference']}");

            return [
                'success' => true,
                'message' => 'Order marked as failed. User wallet has been refunded.',
                'reference' => $txn['reference'],
                'refunded' => $amount,
            ];
        } catch (PDOException $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            error_log("failAndRefundManualOrder: " . $e->getMessage());
            return ['success' => false, 'message' => 'Refund failed. Please try again or check the database.'];
        }
    }

    /**
     * Load a pending manual order for admin action.
     */
    private function getManualOrderForAction(int $transactionId): array {
        if ($transactionId <= 0) {
            return ['ok' => false, 'message' => 'Invalid order ID.'];
        }

        $types = self::manualOrderTypes();
        $placeholders = implode(',', array_fill(0, count($types), '?'));

        $stmt = $this->pdo->prepare(
            "SELECT * FROM transactions WHERE id = ? AND status = 'pending' AND type IN ($placeholders) LIMIT 1"
        );
        $stmt->execute(array_merge([$transactionId], $types));
        $txn = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$txn) {
            return ['ok' => false, 'message' => 'Pending order not found or already processed.'];
        }

        return ['ok' => true, 'transaction' => $txn];
    }

    /**
     * Get all API configurations, grouped by service.
     * @return array
     */
    public function getApiConfigs() {
        $configs = [];
        try {
            // Get active config for each service type
            $stmt = $this->pdo->query("
                SELECT * FROM api_service_configs 
                WHERE status = 'active'
                ORDER BY service_type
            ");
            while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
                $configs[$row['service_type']] = $row;
            }
        } catch (PDOException $e) {
            // log error
        }
        return $configs;
    }

    /**
     * Update a specific API configuration.
     * Uses DELETE + INSERT pattern to ensure clean replacement when switching providers.
     * @param array $data
     * @return bool
     */
    public function updateApiConfig(array $data) {
        try {
            $this->pdo->beginTransaction();
            
            // Step 1: Delete existing config for this service type
            $deleteStmt = $this->pdo->prepare("DELETE FROM api_service_configs WHERE service_type = ?");
            $deleteStmt->execute([$data['service_type']]);
            
            // Step 2: Insert new config
            $sql = "INSERT INTO api_service_configs (service_type, provider_id, provider_name, base_url, endpoint_path, api_key, api_secret, username, status, test_mode, priority)
                    VALUES (:service_type, :provider_id, :provider_name, :base_url, :endpoint_path, :api_key, :api_secret, :username, :status, :test_mode, 1)";
            $stmt = $this->pdo->prepare($sql);
            
            $success = $stmt->execute([
                ':service_type' => $data['service_type'],
                ':provider_id' => $data['provider_id'] ?: null,
                ':provider_name' => $data['provider_name'],
                ':base_url' => $data['base_url'],
                ':endpoint_path' => $data['endpoint_path'] ?? '',
                ':api_key' => $data['api_key'],
                ':api_secret' => $data['api_secret'] ?? null,
                ':username' => $data['username'] ?? null,
                ':status' => $data['status'] ?? 'active',
                ':test_mode' => $data['test_mode'] ?? 0
            ]);

            if ($success) {
                $this->pdo->commit();
                $this->logActivity("Updated API settings for '{$data['service_type']}'.");
            } else {
                $this->pdo->rollBack();
            }
            
            return $success;

        } catch (PDOException $e) {
            $this->pdo->rollBack();
            error_log("API Config Update Failed: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Get all networks.
     * @return array
     */
    public function getNetworks() {
        try {
            return $this->pdo->query("SELECT * FROM networks ORDER BY name ASC")->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            return [];
        }
    }

    /**
     * Update a network's details.
     * @param array $data
     * @return bool
     */
    public function updateNetwork(array $data) {
        try {
            $sql = "UPDATE networks SET airtime_discount = :airtime_discount, data_discount = :data_discount, status = :status WHERE id = :id";
            $stmt = $this->pdo->prepare($sql);
            return $stmt->execute([
                ':airtime_discount' => $data['airtime_discount'],
                ':data_discount' => $data['data_discount'],
                ':status' => $data['status'],
                ':id' => $data['id']
            ]);
        } catch (PDOException $e) {
            error_log("Network Update Failed: " . $e->getMessage());
            return false;
        }
    }

    // --- Data Plan Management ---

    public function getDataPlans() {
        try {
            $sql = "SELECT dp.*, n.name as network_name FROM data_plans dp JOIN networks n ON dp.network_id = n.id ORDER BY n.name, dp.price ASC";
            return $this->pdo->query($sql)->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            return [];
        }
    }

    public function getDataPlanById($id) {
        $stmt = $this->pdo->prepare("SELECT * FROM data_plans WHERE id = ?");
        $stmt->execute([$id]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    public function getDataPlanTypes() {
        try {
            return $this->pdo->query("SELECT * FROM data_plan_types ORDER BY name ASC")->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            return [];
        }
    }

    public function createDataPlan($data) {
        try {
            $sql = "INSERT INTO data_plans (network_id, name, plan_type, plan_type_id, size, price, api_price, api_plan_id, validity, status) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
            $stmt = $this->pdo->prepare($sql);
            return $stmt->execute([
                $data['network_id'], $data['name'], $data['plan_type'], $data['plan_type_id'] ?? null,
                $data['size'] ?? '', $data['price'], $data['api_price'] ?? $data['price'], $data['api_plan_id'], $data['validity'], $data['status']
            ]);
        } catch (PDOException $e) {
            error_log("Create Data Plan Failed: " . $e->getMessage());
            return false;
        }
    }

    public function updateDataPlan($data) {
        try {
            $sql = "UPDATE data_plans SET network_id = ?, name = ?, plan_type = ?, plan_type_id = ?, size = ?, price = ?, api_price = ?, api_plan_id = ?, validity = ?, status = ? WHERE id = ?";
            $stmt = $this->pdo->prepare($sql);
            return $stmt->execute([
                $data['network_id'], $data['name'], $data['plan_type'], $data['plan_type_id'] ?? null,
                $data['size'] ?? '', $data['price'], $data['api_price'] ?? $data['price'], $data['api_plan_id'], $data['validity'], $data['status'], $data['id']
            ]);
        } catch (PDOException $e) {
            error_log("Update Data Plan Failed: " . $e->getMessage());
            return false;
        }
    }

    public function deleteDataPlan($id) {
        try {
            $stmt = $this->pdo->prepare("DELETE FROM data_plans WHERE id = ?");
            return $stmt->execute([$id]);
        } catch (PDOException $e) {
            error_log("Delete Data Plan Failed: " . $e->getMessage());
            return false;
        }
    }

    // --- Cable Plan Management ---

    public function getCableProviders() {
        $cable = new CableTV();
        return $cable->getProviders();
    }

    public function getCablePlans() {
        try {
            $sql = "SELECT cp.*, p.name as provider_name FROM cable_plans cp JOIN cable_providers p ON cp.provider_id = p.id ORDER BY p.name, cp.price ASC";
            return $this->pdo->query($sql)->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            return [];
        }
    }

    public function getCablePlanById($id) {
        $stmt = $this->pdo->prepare("SELECT * FROM cable_plans WHERE id = ?");
        $stmt->execute([$id]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    public function createCablePlan($data) {
        try {
            $sql = "INSERT INTO cable_plans (provider_id, api_provider_id, name, price, api_price, api_plan_id, status) VALUES (?, ?, ?, ?, ?, ?, ?)";
            $stmt = $this->pdo->prepare($sql);
            return $stmt->execute([
                $data['provider_id'],
                !empty($data['api_provider_id']) ? $data['api_provider_id'] : null,
                $data['name'],
                $data['price'],
                $data['api_price'] ?? $data['price'],
                $data['api_plan_id'],
                $data['status'],
            ]);
        } catch (PDOException $e) {
            return false;
        }
    }

    public function updateCablePlan($data) {
        try {
            $sql = "UPDATE cable_plans SET provider_id = ?, api_provider_id = ?, name = ?, price = ?, api_price = ?, api_plan_id = ?, status = ? WHERE id = ?";
            $stmt = $this->pdo->prepare($sql);
            return $stmt->execute([
                $data['provider_id'],
                !empty($data['api_provider_id']) ? $data['api_provider_id'] : null,
                $data['name'],
                $data['price'],
                $data['api_price'] ?? $data['price'],
                $data['api_plan_id'],
                $data['status'],
                $data['id'],
            ]);
        } catch (PDOException $e) {
            return false;
        }
    }

    public function deleteCablePlan($id) {
        try {
            $stmt = $this->pdo->prepare("DELETE FROM cable_plans WHERE id = ?");
            return $stmt->execute([$id]);
        } catch (PDOException $e) {
            return false;
        }
    }

    public function createCableProvider(string $name) {
        try {
            $stmt = $this->pdo->prepare("INSERT INTO cable_providers (name) VALUES (?)");
            return $stmt->execute([strtolower(trim($name))]);
        } catch (PDOException $e) {
            return false;
        }
    }

    public function updateCableProvider(int $id, string $name) {
        try {
            $stmt = $this->pdo->prepare("UPDATE cable_providers SET name = ? WHERE id = ?");
            return $stmt->execute([strtolower(trim($name)), $id]);
        } catch (PDOException $e) {
            return false;
        }
    }

    public function deleteCableProvider(int $id) {
        try {
            $stmt = $this->pdo->prepare("DELETE FROM cable_providers WHERE id = ?");
            return $stmt->execute([$id]);
        } catch (PDOException $e) {
            return false;
        }
    }

    public function getElectricityDiscos() {
        try {
            return $this->pdo->query(
                "SELECT * FROM electricity_discos ORDER BY name ASC"
            )->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            return [];
        }
    }

    public function createElectricityDisco(array $data) {
        try {
            $stmt = $this->pdo->prepare(
                "INSERT INTO electricity_discos (name, code, status) VALUES (?, ?, ?)"
            );
            return $stmt->execute([
                trim($data['name']),
                strtolower(trim($data['code'])),
                $data['status'] ?? 'active',
            ]);
        } catch (PDOException $e) {
            return false;
        }
    }

    public function updateElectricityDisco(array $data) {
        try {
            $stmt = $this->pdo->prepare(
                "UPDATE electricity_discos SET name = ?, code = ?, status = ? WHERE id = ?"
            );
            return $stmt->execute([
                trim($data['name']),
                strtolower(trim($data['code'])),
                $data['status'] ?? 'active',
                $data['id'],
            ]);
        } catch (PDOException $e) {
            return false;
        }
    }

    public function deleteElectricityDisco(int $id) {
        try {
            $stmt = $this->pdo->prepare("DELETE FROM electricity_discos WHERE id = ?");
            return $stmt->execute([$id]);
        } catch (PDOException $e) {
            return false;
        }
    }

    public function getActivityLog() {
        try {
            $sql = "SELECT l.*, a.name as first_name, '' as last_name FROM admin_activity_log l JOIN admins a ON l.admin_id = a.id ORDER BY l.created_at DESC";
            return $this->pdo->query($sql)->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            return [];
        }
    }

    // --- Transaction Management ---

    public function getAllTransactions(int $page = 1, int $limit = 20, $filters = []) {
        $offset = ($page - 1) * $limit;
        $sql = "SELECT t.*, u.first_name, u.last_name FROM transactions t JOIN users u ON t.user_id = u.id";
        $countSql = "SELECT COUNT(t.id) FROM transactions t JOIN users u ON t.user_id = u.id";
        
        $whereClauses = [];
        $params = [];

        if (!empty($filters['search'])) {
            $whereClauses[] = "(t.reference LIKE ? OR t.recipient_phone LIKE ? OR u.phone LIKE ?)";
            $searchTerm = '%' . $filters['search'] . '%';
            $params[] = $searchTerm;
            $params[] = $searchTerm;
            $params[] = $searchTerm;
        }

        if (!empty($whereClauses)) {
            $sql .= " WHERE " . implode(' AND ', $whereClauses);
            $countSql .= " WHERE " . implode(' AND ', $whereClauses);
        }

        $sql .= " ORDER BY t.created_at DESC LIMIT :limit OFFSET :offset";
        
        try {
            $countStmt = $this->pdo->prepare($countSql);
            $countStmt->execute($params);
            $total_records = $countStmt->fetchColumn();

            $stmt = $this->pdo->prepare($sql);
            // Bind search params
            for ($i = 0; $i < count($params); $i++) {
                $stmt->bindParam($i + 1, $params[$i]);
            }
            // Bind pagination params
            $stmt->bindParam(':limit', $limit, PDO::PARAM_INT);
            $stmt->bindParam(':offset', $offset, PDO::PARAM_INT);
            
            $stmt->execute();
            $transactions = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            return [
                'transactions' => $transactions,
                'total_records' => $total_records,
                'current_page' => $page,
                'total_pages' => ceil($total_records / $limit)
            ];
        } catch (PDOException $e) {
            error_log("Get All Transactions Failed: " . $e->getMessage());
            return ['transactions' => [], 'total_records' => 0, 'current_page' => 1, 'total_pages' => 1];
        }
    }

    // --- Exam Provider Methods ---

    public function getExamProviders() {
        $stmt = $this->pdo->query("SELECT * FROM exam_providers ORDER BY name ASC");
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getExamProviderById($id) {
        $stmt = $this->pdo->prepare("SELECT * FROM exam_providers WHERE id = ?");
        $stmt->execute([$id]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    public function updateExamProvider($data) {
        $stmt = $this->pdo->prepare(
            "UPDATE exam_providers SET name = ?, price = ?, api_price = ?, api_service_id = ?, status = ? WHERE id = ?"
        );
        return $stmt->execute([
            $data['name'], $data['price'],
            ($data['api_price'] !== '' && $data['api_price'] !== null) ? $data['api_price'] : null,
            $data['api_service_id'] ?? null,
            $data['status'], $data['id']
        ]);
    }

    public function createExamProvider($data) {
        $stmt = $this->pdo->prepare(
            "INSERT INTO exam_providers (name, price, api_price, api_service_id, status) VALUES (?, ?, ?, ?, ?)"
        );
        return $stmt->execute([
            $data['name'], $data['price'],
            ($data['api_price'] !== '' && $data['api_price'] !== null) ? $data['api_price'] : null,
            $data['api_service_id'] ?? null,
            $data['status']
        ]);
    }

    public function deleteExamProvider($id) {
        $stmt = $this->pdo->prepare("DELETE FROM exam_providers WHERE id = ?");
        return $stmt->execute([$id]);
    }

    /**
     * Update a user's login details (phone and/or password).
     * @param int $user_id
     * @param string|null $phone New phone number (null = don't change)
     * @param string|null $password New plain-text password (null = don't change)
     * @return array ['success' => bool, 'message' => string]
     */
    public function updateUserLoginDetails(int $user_id, ?string $phone = null, ?string $password = null) {
        try {
            $updates = [];
            $params = [];

            if ($phone !== null && $phone !== '') {
                // Check if phone is already used by another user
                $checkStmt = $this->pdo->prepare("SELECT id FROM users WHERE phone = ? AND id != ?");
                $checkStmt->execute([$phone, $user_id]);
                if ($checkStmt->fetch()) {
                    return ['success' => false, 'message' => 'Phone number is already in use by another user.'];
                }
                $updates[] = "phone = ?";
                $params[] = $phone;
            }

            if ($password !== null && $password !== '') {
                if (strlen($password) < 6) {
                    return ['success' => false, 'message' => 'Password must be at least 6 characters.'];
                }
                $updates[] = "password = ?";
                $params[] = password_hash($password, PASSWORD_DEFAULT);
            }

            if (empty($updates)) {
                return ['success' => false, 'message' => 'No changes provided.'];
            }

            $params[] = $user_id;
            $sql = "UPDATE users SET " . implode(', ', $updates) . " WHERE id = ?";
            $stmt = $this->pdo->prepare($sql);
            $stmt->execute($params);

            // Build log message
            $changed = [];
            if ($phone !== null && $phone !== '') $changed[] = 'phone';
            if ($password !== null && $password !== '') $changed[] = 'password';
            $this->logActivity("Changed user #{$user_id} login details: " . implode(', ', $changed));

            return ['success' => true, 'message' => 'User login details updated successfully.'];
        } catch (PDOException $e) {
            error_log("Update User Login Details Failed: " . $e->getMessage());
            return ['success' => false, 'message' => 'Database error. Please try again.'];
        }
    }

    // --- Smile Plan Management ---

    public function getAllSmilePlans() {
        try {
            $sql = "SELECT sp.*, ap.name as provider_name 
                    FROM smile_plans sp 
                    LEFT JOIN api_providers ap ON sp.api_provider_id = ap.id 
                    ORDER BY sp.price ASC";
            return $this->pdo->query($sql)->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log("Get Smile Plans Failed: " . $e->getMessage());
            return [];
        }
    }

    public function getSmilePlanById($id) {
        $stmt = $this->pdo->prepare("SELECT * FROM smile_plans WHERE id = ?");
        $stmt->execute([$id]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    public function addSmilePlan($data) {
        try {
            $sql = "INSERT INTO smile_plans (api_provider_id, name, data_amount, validity, price, api_price, api_plan_id, status) VALUES (?, ?, ?, ?, ?, ?, ?, ?)";
            $stmt = $this->pdo->prepare($sql);
            return $stmt->execute([
                $data['api_provider_id'] ?? null, $data['name'], $data['data_amount'], $data['validity'],
                $data['price'], $data['api_price'], $data['api_plan_id'], $data['status']
            ]);
        } catch (PDOException $e) {
            error_log("Add Smile Plan Failed: " . $e->getMessage());
            return false;
        }
    }

    public function updateSmilePlan($id, $data) {
        try {
            $sql = "UPDATE smile_plans SET api_provider_id = ?, name = ?, data_amount = ?, validity = ?, price = ?, api_price = ?, api_plan_id = ?, status = ? WHERE id = ?";
            $stmt = $this->pdo->prepare($sql);
            return $stmt->execute([
                $data['api_provider_id'] ?? null, $data['name'], $data['data_amount'], $data['validity'],
                $data['price'], $data['api_price'], $data['api_plan_id'], $data['status'], $id
            ]);
        } catch (PDOException $e) {
            error_log("Update Smile Plan Failed: " . $e->getMessage());
            return false;
        }
    }

    public function deleteSmilePlan($id) {
        try {
            $stmt = $this->pdo->prepare("DELETE FROM smile_plans WHERE id = ?");
            return $stmt->execute([$id]);
        } catch (PDOException $e) {
            error_log("Delete Smile Plan Failed: " . $e->getMessage());
            return false;
        }
    }

    // --- Alpha Plan Management ---

    public function getAllAlphaPlans() {
        try {
            $sql = "SELECT ap.*, apr.name as provider_name 
                    FROM alpha_plans ap 
                    LEFT JOIN api_providers apr ON ap.api_provider_id = apr.id 
                    ORDER BY ap.price ASC";
            return $this->pdo->query($sql)->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log("Get Alpha Plans Failed: " . $e->getMessage());
            return [];
        }
    }

    public function getAlphaPlanById($id) {
        $stmt = $this->pdo->prepare("SELECT * FROM alpha_plans WHERE id = ?");
        $stmt->execute([$id]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    public function addAlphaPlan($data) {
        try {
            $sql = "INSERT INTO alpha_plans (api_provider_id, name, data_amount, validity, price, api_price, api_plan_id, status) VALUES (?, ?, ?, ?, ?, ?, ?, ?)";
            $stmt = $this->pdo->prepare($sql);
            return $stmt->execute([
                $data['api_provider_id'] ?? null, $data['name'], $data['data_amount'], $data['validity'],
                $data['price'], $data['api_price'], $data['api_plan_id'], $data['status']
            ]);
        } catch (PDOException $e) {
            error_log("Add Alpha Plan Failed: " . $e->getMessage());
            return false;
        }
    }

    public function updateAlphaPlan($id, $data) {
        try {
            $sql = "UPDATE alpha_plans SET api_provider_id = ?, name = ?, data_amount = ?, validity = ?, price = ?, api_price = ?, api_plan_id = ?, status = ? WHERE id = ?";
            $stmt = $this->pdo->prepare($sql);
            return $stmt->execute([
                $data['api_provider_id'] ?? null, $data['name'], $data['data_amount'], $data['validity'],
                $data['price'], $data['api_price'], $data['api_plan_id'], $data['status'], $id
            ]);
        } catch (PDOException $e) {
            error_log("Update Alpha Plan Failed: " . $e->getMessage());
            return false;
        }
    }

    public function deleteAlphaPlan($id) {
        try {
            $stmt = $this->pdo->prepare("DELETE FROM alpha_plans WHERE id = ?");
            return $stmt->execute([$id]);
        } catch (PDOException $e) {
            error_log("Delete Alpha Plan Failed: " . $e->getMessage());
            return false;
        }
    }

    // --- Kirani Plan Management ---

    public function getAllKiraniPlans() {
        try {
            $sql = "SELECT kp.*, ap.name as provider_name 
                    FROM kirani_plans kp 
                    LEFT JOIN api_providers ap ON kp.api_provider_id = ap.id 
                    ORDER BY kp.price ASC";
            return $this->pdo->query($sql)->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log("Get Kirani Plans Failed: " . $e->getMessage());
            return [];
        }
    }

    public function getKiraniPlanById($id) {
        $stmt = $this->pdo->prepare("SELECT * FROM kirani_plans WHERE id = ?");
        $stmt->execute([$id]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    public function addKiraniPlan($data) {
        try {
            $sql = "INSERT INTO kirani_plans (api_provider_id, name, data_amount, validity, price, api_price, api_plan_id, status) VALUES (?, ?, ?, ?, ?, ?, ?, ?)";
            $stmt = $this->pdo->prepare($sql);
            return $stmt->execute([
                $data['api_provider_id'] ?? null, $data['name'], $data['data_amount'], $data['validity'],
                $data['price'], $data['api_price'], $data['api_plan_id'], $data['status']
            ]);
        } catch (PDOException $e) {
            error_log("Add Kirani Plan Failed: " . $e->getMessage());
            return false;
        }
    }

    public function updateKiraniPlan($id, $data) {
        try {
            $sql = "UPDATE kirani_plans SET api_provider_id = ?, name = ?, data_amount = ?, validity = ?, price = ?, api_price = ?, api_plan_id = ?, status = ? WHERE id = ?";
            $stmt = $this->pdo->prepare($sql);
            return $stmt->execute([
                $data['api_provider_id'] ?? null, $data['name'], $data['data_amount'], $data['validity'],
                $data['price'], $data['api_price'], $data['api_plan_id'], $data['status'], $id
            ]);
        } catch (PDOException $e) {
            error_log("Update Kirani Plan Failed: " . $e->getMessage());
            return false;
        }
    }

    public function deleteKiraniPlan($id) {
        try {
            $stmt = $this->pdo->prepare("DELETE FROM kirani_plans WHERE id = ?");
            return $stmt->execute([$id]);
        } catch (PDOException $e) {
            error_log("Delete Kirani Plan Failed: " . $e->getMessage());
            return false;
        }
    }
}
