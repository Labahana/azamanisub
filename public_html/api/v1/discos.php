<?php
/**
 * Electricity DISCOs Endpoint
 * GET /api/v1/discos — Returns all active electricity distributors.
 */

if (!defined('APP_RUNNING')) {
    exit('Direct access forbidden');
}

function handleDiscos($request, $api) {
    $electricity = new Electricity();
    $discos = $electricity->getDiscos();
    
    $formatted = [];
    foreach ($discos as $disco) {
        $formatted[] = [
            'id' => (int)$disco['id'],
            'name' => $disco['name'],
            'code' => $disco['code'] ?? '',
        ];
    }
    
    return ResellerAPI::success('DISCOs retrieved', [
        'discos' => $formatted
    ]);
}
?>
