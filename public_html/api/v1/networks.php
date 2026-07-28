<?php
/**
 * Networks Endpoint
 * GET /api/v1/networks
 *
 * Returns active networks with airtime/data discount rates for app display.
 */

function handleNetworks($api, $request, $method) {
    if ($method !== 'GET') {
        return ResellerAPI::error('Method not allowed', 'METHOD_NOT_ALLOWED', 405);
    }

    $pdo = Database::getInstance()->getConnection();
    $stmt = $pdo->query("
        SELECT id, name, code, airtime_discount, data_discount, image_url, sort_order
        FROM networks
        WHERE status = 'active'
        ORDER BY FIELD(name, 'MTN', 'Airtel', 'Glo', '9mobile'), name ASC
    ");
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $networks = [];
    foreach ($rows as $row) {
        $networks[] = [
            'id' => (int) $row['id'],
            'name' => $row['name'],
            'code' => $row['code'],
            'airtime_discount' => number_format((float) ($row['airtime_discount'] ?? 0), 2, '.', ''),
            'data_discount' => number_format((float) ($row['data_discount'] ?? 0), 2, '.', ''),
            'image_url' => $row['image_url'],
        ];
    }

    return ResellerAPI::success('Networks retrieved', [
        'count' => count($networks),
        'networks' => $networks,
    ]);
}
