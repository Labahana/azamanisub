<?php
/**
 * Plans Listing Endpoints
 * GET /api/v1/plans/data
 * GET /api/v1/plans/cable
 */

function handleDataPlans($api, $request) {
    $pdo = Database::getInstance()->getConnection();
    
    $network = $request['network'] ?? null;
    
    $sql = "
        SELECT dp.id, dp.name, dp.size, dp.validity, dp.price, dp.api_price, dp.plan_type, n.name as network, n.code as network_code
        FROM data_plans dp
        JOIN networks n ON dp.network_id = n.id
        WHERE dp.status = 'active'
    ";
    
    $params = [];
    if ($network) {
        $sql .= " AND (n.code = ? OR n.name = ?)";
        $params[] = strtoupper($network);
        $params[] = $network;
    }
    
    $sql .= " ORDER BY n.sort_order, dp.price ASC";
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $plans = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    $user = $api->getUser();
    $isReseller = ($user['role'] ?? 'user') === 'reseller';
    
    // Format plans
    $formatted = [];
    foreach ($plans as $plan) {
        $price = (float)(($isReseller && ($plan['api_price'] ?? 0) > 0) ? $plan['api_price'] : $plan['price']);
        $formatted[] = [
            'id' => (int)$plan['id'],
            'network' => $plan['network'],
            'network_code' => $plan['network_code'],
            'name' => $plan['name'],
            'size' => $plan['size'],
            'validity' => $plan['validity'],
            'type' => $plan['plan_type'],
            'price' => number_format($price, 2, '.', '')
        ];
    }
    
    return ResellerAPI::success('Data plans retrieved', [
        'count' => count($formatted),
        'plans' => $formatted
    ]);
}

function handleCablePlans($api, $request) {
    $pdo = Database::getInstance()->getConnection();

    $provider = $request['provider'] ?? null;

    $sql = "SELECT cp.id, cp.name, cp.price, cp.api_plan_id, cp.api_price, p.name AS provider_name
            FROM cable_plans cp
            JOIN cable_providers p ON cp.provider_id = p.id
            WHERE cp.status = 'active'";

    $params = [];
    if ($provider) {
        $sql .= " AND LOWER(p.name) LIKE ?";
        $params[] = '%' . strtolower(trim($provider)) . '%';
    }

    $sql .= " ORDER BY p.name, cp.price ASC";

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $plans = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $formatted = [];
    foreach ($plans as $plan) {
        $formatted[] = [
            'id' => (int)$plan['id'],
            'provider' => strtoupper($plan['provider_name']),
            'name' => $plan['name'],
            'price' => number_format((float)$plan['price'], 2, '.', ''),
            'api_price' => $plan['api_price'] !== null
                ? number_format((float)$plan['api_price'], 2, '.', '')
                : null,
            'api_plan_id' => $plan['api_plan_id'],
        ];
    }

    return ResellerAPI::success('Cable plans retrieved', [
        'count' => count($formatted),
        'plans' => $formatted
    ]);
}

function handleExamPlans($api, $request) {
    $pdo = Database::getInstance()->getConnection();
    
    $sql = "SELECT id, name, price, api_price FROM exam_providers WHERE status = 'active' ORDER BY name ASC";
    $stmt = $pdo->prepare($sql);
    $stmt->execute();
    $providers = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $user = $api->getUser();
    $isReseller = ($user['role'] ?? 'user') === 'reseller';
    
    // Format plans
    $formatted = [];
    foreach ($providers as $provider) {
        $price = (float)(($isReseller && ($provider['api_price'] ?? 0) > 0) ? $provider['api_price'] : $provider['price']);
        
        $formatted[] = [
            'id' => (int)$provider['id'],
            'name' => $provider['name'],
            'price' => number_format($price, 2, '.', '')
        ];
    }
    
    return ResellerAPI::success('Exam plans retrieved', [
        'count' => count($formatted),
        'plans' => $formatted
    ]);
}

function handleSmilePlans($api, $request) {
    $pdo = Database::getInstance()->getConnection();
    
    $sql = "SELECT id, name, data_amount, validity, price, api_price FROM smile_plans WHERE status = 'active' ORDER BY price ASC";
    $stmt = $pdo->prepare($sql);
    $stmt->execute();
    $plans = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    $user = $api->getUser();
    $isReseller = ($user['role'] ?? 'user') === 'reseller';
    
    $formatted = [];
    foreach ($plans as $plan) {
        $price = (float)(($isReseller && ($plan['api_price'] ?? 0) > 0) ? $plan['api_price'] : $plan['price']);
        $formatted[] = [
            'id' => (int)$plan['id'],
            'name' => $plan['name'],
            'data_amount' => $plan['data_amount'],
            'validity' => $plan['validity'],
            'price' => number_format($price, 2, '.', '')
        ];
    }
    
    return ResellerAPI::success('Smile plans retrieved', [
        'count' => count($formatted),
        'plans' => $formatted
    ]);
}

function handleAlphaPlans($api, $request) {
    $pdo = Database::getInstance()->getConnection();
    
    $sql = "SELECT id, name, data_amount, validity, price, api_price FROM alpha_plans WHERE status = 'active' ORDER BY price ASC";
    $stmt = $pdo->prepare($sql);
    $stmt->execute();
    $plans = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    $user = $api->getUser();
    $isReseller = ($user['role'] ?? 'user') === 'reseller';
    
    $formatted = [];
    foreach ($plans as $plan) {
        $price = (float)(($isReseller && ($plan['api_price'] ?? 0) > 0) ? $plan['api_price'] : $plan['price']);
        $formatted[] = [
            'id' => (int)$plan['id'],
            'name' => $plan['name'],
            'data_amount' => $plan['data_amount'],
            'validity' => $plan['validity'],
            'price' => number_format($price, 2, '.', '')
        ];
    }
    
    return ResellerAPI::success('Alpha plans retrieved', [
        'count' => count($formatted),
        'plans' => $formatted
    ]);
}

function handleKiraniPlans($api, $request) {
    $pdo = Database::getInstance()->getConnection();
    
    $sql = "SELECT id, name, data_amount, validity, price, api_price FROM kirani_plans WHERE status = 'active' ORDER BY price ASC";
    $stmt = $pdo->prepare($sql);
    $stmt->execute();
    $plans = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    $user = $api->getUser();
    $isReseller = ($user['role'] ?? 'user') === 'reseller';
    
    $formatted = [];
    foreach ($plans as $plan) {
        $price = (float)(($isReseller && ($plan['api_price'] ?? 0) > 0) ? $plan['api_price'] : $plan['price']);
        $formatted[] = [
            'id' => (int)$plan['id'],
            'name' => $plan['name'],
            'data_amount' => $plan['data_amount'],
            'validity' => $plan['validity'],
            'price' => number_format($price, 2, '.', '')
        ];
    }
    
    return ResellerAPI::success('Kirani plans retrieved', [
        'count' => count($formatted),
        'plans' => $formatted
    ]);
}
?>
