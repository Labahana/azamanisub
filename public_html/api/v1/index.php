<?php
/**
 * Reseller API v1 Router
 * 
 * Main entry point for all API requests.
 * URL: /api/v1/
 */

// Set JSON response header
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Authorization, Content-Type, api_key');

// Handle preflight OPTIONS request BEFORE rate limiting
// Browsers send an automatic OPTIONS request before every cross-origin API call.
// These must not count against the rate limit or the limit is exhausted at 2x speed.
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

define('APP_RUNNING', true);
define('IS_API', true);

$startTime = microtime(true);

require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/constants.php';
require_once __DIR__ . '/../../config/autoload.php';
require_once __DIR__ . '/../../includes/helpers.php';

// --- IP-BASED RATE LIMITING (DoS Protection) ---
// Allow 120 requests per minute per IP to protect the database
$rateLimiter = new RateLimiter(120, 60);
if (!$rateLimiter->check($_SERVER['REMOTE_ADDR'] ?? '0.0.0.0')) {
    http_response_code(429);
    echo json_encode([
        'status' => 'error',
        'message' => 'Too many requests. Please slow down.',
        'code' => 'RATE_LIMIT_EXCEEDED'
    ]);
    exit;
}

// Parse endpoint from URL
$requestUri = $_SERVER['REQUEST_URI'];
$basePath = '/api/v1/';
$pathStart = strpos($requestUri, $basePath);
$endpoint = '';

if ($pathStart !== false) {
    $path = substr($requestUri, $pathStart + strlen($basePath));
    $endpoint = strtok($path, '?'); // Remove query string
    $endpoint = trim($endpoint, '/');
}

// Get request data
$method = $_SERVER['REQUEST_METHOD'];
$input = json_decode(file_get_contents('php://input'), true) ?? [];
$request = array_merge($_GET, $_POST, $input);

// Initialize API
$api = new ResellerAPI();

// Authenticate (except for docs and login endpoints)
if ($endpoint !== 'docs' && $endpoint !== 'login' && $endpoint !== 'app-login' && $endpoint !== 'app-register' && $endpoint !== 'app-refresh' && $endpoint !== 'referrals/validate' && $endpoint !== '') {
    if (!$api->authenticate()) {
        $response = ResellerAPI::error('Invalid or missing API key', 'UNAUTHORIZED', 401);
        echo json_encode($response);
        exit;
    }
    
    // Check rate limit (only for API-key users; JWT app users are covered by IP rate limiter above)
    if (!$api->isJwtAuth() && !$api->checkRateLimit()) {
        $response = ResellerAPI::error('Rate limit exceeded. Try again later.', 'RATE_LIMIT', 429);
        echo json_encode($response);
        exit;
    }
}

// Route to appropriate handler
$response = null;

switch ($endpoint) {
    case '':
    case 'docs':
        $response = [
            'status' => 'success',
            'message' => 'VTU Reseller API v1',
            'endpoints' => [
                'GET /balance' => 'Get wallet balance',
                'GET /wallet' => 'Get wallet balance, funding accounts, and KYC status',
                'POST /wallet/kyc' => 'Submit BVN or NIN for wallet funding account',
                'POST /airtime' => 'Purchase airtime',
                'POST /data' => 'Purchase data bundle',
                'POST /cable' => 'Pay cable subscription',
                'POST /electricity' => 'Pay electricity bill',
                'POST /exam' => 'Buy exam pins',
                'GET /profile' => 'Get user profile',
                'GET /transaction/{ref}' => 'Check transaction status',
                'GET /plans/data' => 'List data plans',
                'GET /plans/cable' => 'List cable plans',
                'GET /plans/exam' => 'List exam plans',
                'GET /networks' => 'List networks with discount rates',
                'GET /referrals' => 'Get my referrals list',
                'GET /referrals/stats' => 'Get referral statistics',
                'POST /referrals/validate' => 'Validate a referral code'
            ],
            'documentation' => url('docs/api.php')
        ];
        break;
        
    case 'balance':
        require_once __DIR__ . '/balance.php';
        $response = handleBalance($api, $request, $method);
        break;

    case 'login':
        require_once __DIR__ . '/login.php';
        $response = handleLogin($request);
        break;

    case 'app-login':
        require_once __DIR__ . '/app-login.php';
        $response = handleAppLogin($request);
        break;

    case 'app-refresh':
        require_once __DIR__ . '/app-refresh.php';
        $response = handleAppRefresh($request);
        break;

    case 'app-register':
        require_once __DIR__ . '/app-register.php';
        $response = handleAppRegister($request);
        break;
        
    case 'airtime':
        require_once __DIR__ . '/airtime.php';
        $response = handleAirtime($api, $request, $method);
        break;
        
    case 'data':
        require_once __DIR__ . '/data.php';
        $response = handleData($api, $request, $method);
        break;
        
    case 'cable':
        require_once __DIR__ . '/cable.php';
        $response = handleCable($api, $request, $method);
        break;

    case 'cable/verify':
        require_once __DIR__ . '/cable-verify.php';
        $response = handleCableVerify($api, $request, $method);
        break;

    case 'cable/providers':
        require_once __DIR__ . '/cable-providers.php';
        $response = handleCableProviders($api, $request, $method);
        break;
        
    case 'electricity':
        require_once __DIR__ . '/electricity.php';
        $response = handleElectricity($api, $request, $method);
        break;

    case 'electricity/verify':
        require_once __DIR__ . '/electricity-verify.php';
        $response = handleElectricityVerify($api, $request, $method);
        break;
        
    case 'exam':
        require_once __DIR__ . '/exam.php';
        $response = handleExam($api, $request, $method);
        break;

    case 'profile':
        require_once __DIR__ . '/profile.php';
        $response = handleProfile($api, $request, $method);
        break;
        
    case 'transactions':
        require_once __DIR__ . '/transactions.php';
        $response = handleTransactions($api, $request, $method);
        break;
        
    case (preg_match('/^transaction\/(.+)$/', $endpoint, $m) ? true : false):
        require_once __DIR__ . '/transaction.php';
        $response = handleTransaction($api, $m[1], $method);
        break;
        
    case 'plans/data':
        require_once __DIR__ . '/plans.php';
        $response = handleDataPlans($api, $request);
        break;
        
    case 'plans/cable':
        require_once __DIR__ . '/plans.php';
        $response = handleCablePlans($api, $request);
        break;

    case 'plans/exam':
        require_once __DIR__ . '/plans.php';
        $response = handleExamPlans($api, $request);
        break;

    case 'networks':
        require_once __DIR__ . '/networks.php';
        $response = handleNetworks($api, $request, $method);
        break;

    case 'wallet/kyc':
        require_once __DIR__ . '/wallet-kyc.php';
        $response = handleWalletKyc($request, $api, $method);
        break;

    case 'wallet':
        require_once __DIR__ . '/wallet.php';
        $response = handleWallet($request, $api, $method);
        break;

    case 'discos':
        require_once __DIR__ . '/discos.php';
        $response = handleDiscos($request, $api);
        break;

    case 'referrals':
        require_once __DIR__ . '/referrals.php';
        $response = handleReferralsList($api, $request, $method);
        break;

    case 'referrals/stats':
        require_once __DIR__ . '/referrals.php';
        $response = handleReferralsStats($api, $request, $method);
        break;

    case 'referrals/validate':
        require_once __DIR__ . '/referrals.php';
        $response = handleReferralsValidate($request, $method);
        break;

    default:
        $response = ResellerAPI::error('Endpoint not found', 'NOT_FOUND', 404);
        break;
}

// Calculate execution time
$executionTime = (int)((microtime(true) - $startTime) * 1000);

// Log request
if ($api->getUser()) {
    $api->logRequest($endpoint, $method, $request, http_response_code(), $response, $executionTime);
}

// Output response
echo json_encode($response);
?>
