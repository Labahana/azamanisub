<?php
/**
 * Exam Pins Endpoint
 * POST /api/v1/exam
 * 
 * Required: exam_type, quantity
 */

function handleExam($api, $request, $method) {
    if ($method !== 'POST') {
        return ResellerAPI::error('Method not allowed', 'METHOD_NOT_ALLOWED', 405);
    }
    
    // Validate required fields
    $examType = $request['exam_type'] ?? null;
    $quantity = $request['quantity'] ?? 1;
    
    if (!$examType) {
        return ResellerAPI::error('Missing required field: exam_type', 'VALIDATION_ERROR');
    }
    
    $quantity = (int)$quantity;
    if ($quantity < 1 || $quantity > 10) {
        return ResellerAPI::error('Quantity must be between 1 and 10', 'VALIDATION_ERROR');
    }
    
    // Get exam provider details from DB
    $pdo = Database::getInstance()->getConnection();
    
    // Map common names to DB names if needed, or search loosely
    $searchTerm = $examType;
    $stmt = $pdo->prepare("SELECT * FROM exam_providers WHERE status = 'active' AND (LOWER(name) LIKE ? OR LOWER(name) = ?)");
    $stmt->execute(['%' . strtolower($searchTerm) . '%', strtolower($searchTerm)]);
    $provider = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$provider) {
        return ResellerAPI::error('Invalid or unavailable exam type: ' . $examType, 'INVALID_EXAM');
    }
    
    // Calculate amount (match the pricing logic in ExamPins::purchase)
    $user = $api->getUser();
    $isReseller = ($user['role'] ?? 'user') === 'reseller';
    $unitPrice = (float)(($isReseller && ($provider['api_price'] ?? 0) > 0) ? $provider['api_price'] : $provider['price']);
    $amount = $unitPrice * $quantity;
    
    // PIN verification (mobile app users only)
    if ($api->isJwtAuth()) {
        $pin = $request['transaction_pin'] ?? $request['pin'] ?? '';
        $pinResult = $api->verifyTransactionPin($pin);
        if (!$pinResult['success']) {
            return ResellerAPI::error($pinResult['message'], 'INVALID_PIN', 403);
        }
    }
    
    // Check balance
    $balance = $api->getBalance();
    if ($balance < $amount) {
        return ResellerAPI::error('Insufficient balance', 'INSUFFICIENT_FUNDS');
    }
    
    
    // Process exam pin purchase
    try {
        $examService = new ExamPins();
        $result = $examService->purchase($user['id'], (int)$provider['id'], $quantity, true);
        
        if ($result['success']) {
            $newBalance = $api->getBalance();
            return ResellerAPI::success('Exam pin purchase successful', [
                'reference' => $result['reference'] ?? null,
                'exam_type' => strtoupper($examType),
                'quantity' => $quantity,
                'pins' => $result['pins'] ?? [],
                'amount' => $amount,
                'balance' => number_format($newBalance, 2, '.', '')
            ]);
        } else {
            return ResellerAPI::error($result['message'] ?? 'Exam pin purchase failed', 'PURCHASE_FAILED');
        }
    } catch (Exception $e) {
        error_log("API Exam Error: " . $e->getMessage());
        return ResellerAPI::error('Service temporarily unavailable', 'SERVICE_ERROR', 503);
    }
}
?>
