<?php
/**
 * Cable Providers Endpoint
 * GET /api/v1/cable/providers
 */

function handleCableProviders($api, $request, $method) {
    if ($method !== 'GET') {
        return ResellerAPI::error('Method not allowed', 'METHOD_NOT_ALLOWED', 405);
    }

    $cable = new CableTV();
    $providers = $cable->getProviders();

    $formatted = [];
    foreach ($providers as $provider) {
        $formatted[] = [
            'id' => (int)$provider['id'],
            'name' => $provider['name'],
            'code' => strtolower($provider['name']),
        ];
    }

    return ResellerAPI::success('Cable providers retrieved', [
        'providers' => $formatted,
    ]);
}
