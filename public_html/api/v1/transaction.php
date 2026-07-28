<?php
/**
 * Transaction Endpoint
 * GET /api/v1/transaction/{reference}
 */

function handleTransaction($api, $reference, $method) {
    if ($method !== 'GET') {
        return ResellerAPI::error('Method not allowed', 'METHOD_NOT_ALLOWED', 405);
    }
    
    if (empty($reference)) {
        return ResellerAPI::error('Transaction reference is required', 'VALIDATION_ERROR');
    }
    
    $user = $api->getUser();
    $pdo = Database::getInstance()->getConnection();
    
    // Find transaction
    $stmt = $pdo->prepare("
        SELECT id, type, service, description, reference, amount, status, created_at
        FROM transactions 
        WHERE reference = ? AND user_id = ?
    ");
    $stmt->execute([$reference, $user['id']]);
    $transaction = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$transaction) {
        return ResellerAPI::error('Transaction not found', 'NOT_FOUND', 404);
    }
    
    return ResellerAPI::success('Transaction retrieved', [
        'reference' => $transaction['reference'],
        'type' => $transaction['type'],
        'service' => $transaction['service'],
        'description' => $transaction['description'],
        'amount' => number_format($transaction['amount'], 2, '.', ''),
        'status' => $transaction['status'],
        'date' => $transaction['created_at']
    ]);
}
?>
