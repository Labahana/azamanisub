<?php
/**
 * Transactions List Endpoint
 * GET /api/v1/transactions
 */

function handleTransactions($api, $request, $method) {
    if ($method !== 'GET') {
        return ResellerAPI::error('Method not allowed', 'METHOD_NOT_ALLOWED', 405);
    }
    
    $user = $api->getUser();
    $pdo = Database::getInstance()->getConnection();
    
    $limit = isset($request['limit']) ? (int)$request['limit'] : 20;
    $limit = min($limit, 50); // Max 50
    $page = isset($request['page']) ? (int)$request['page'] : 1;
    $offset = ($page - 1) * $limit;
    $status = $request['status'] ?? null;
    
    // Build WHERE clause
    $where = "WHERE user_id = ?";
    $params = [$user['id']];
    
    if ($status && in_array($status, ['successful', 'pending', 'failed'])) {
        $where .= " AND status = ?";
        $params[] = $status;
    }
    
    // Get total count for pagination
    $countStmt = $pdo->prepare("SELECT COUNT(*) FROM transactions $where");
    $countStmt->execute($params);
    $totalCount = (int)$countStmt->fetchColumn();
    $totalPages = max(1, (int)ceil($totalCount / $limit));
    
    // Fetch transactions
    $stmt = $pdo->prepare("
        SELECT id, type, service, description, reference, amount, status, created_at
        FROM transactions 
        $where
        ORDER BY created_at DESC
        LIMIT ? OFFSET ?
    ");
    
    // Bind params
    $i = 1;
    foreach ($params as $p) {
        $stmt->bindValue($i++, $p);
    }
    $stmt->bindValue($i++, $limit, PDO::PARAM_INT);
    $stmt->bindValue($i++, $offset, PDO::PARAM_INT);
    
    $stmt->execute();
    $transactions = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Format data
    $transactionsList = [];
    foreach ($transactions as $t) {
        $transactionsList[] = [
            'id' => $t['id'],
            'reference' => $t['reference'],
            'type' => $t['type'],
            'service' => $t['service'],
            'description' => $t['description'],
            'amount' => (float)$t['amount'],
            'status' => $t['status'],
            'created_at' => $t['created_at']
        ];
    }

    // Return direct array as per API documentation
    return ResellerAPI::success('Transactions retrieved', $transactionsList);
}
?>
