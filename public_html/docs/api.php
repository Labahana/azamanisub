<?php
/**
 * Public API Documentation Page
 */
$pageTitle = 'API Documentation';
$showHeader = false; // Standalone page

define('APP_RUNNING', true);
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/constants.php';
require_once __DIR__ . '/../includes/helpers.php';

$baseUrl = rtrim(BASE_URL, '/') . '/api/v1';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>API Documentation - <?php echo SITE_NAME; ?></title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Fira+Code:wght@400;500&display=swap" rel="stylesheet">
    <style>
        :root {
            --primary: #0066cc;
            --success: #28a745;
            --warning: #ffc107;
            --danger: #dc3545;
            --dark: #1a1a2e;
            --light: #f8f9fa;
            --code-bg: #1e1e1e;
        }
        
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Inter', sans-serif; background: var(--light); color: #333; line-height: 1.6; }
        
        .docs-container { display: flex; min-height: 100vh; }
        
        /* Sidebar */
        .sidebar { width: 280px; background: var(--dark); color: white; padding: 30px 0; position: fixed; height: 100vh; overflow-y: auto; }
        .sidebar-header { padding: 0 25px 25px; border-bottom: 1px solid rgba(255,255,255,0.1); }
        .sidebar-header h2 { font-size: 20px; margin-bottom: 5px; }
        .sidebar-header span { font-size: 12px; color: rgba(255,255,255,0.6); }
        .nav-section { padding: 20px 25px 10px; font-size: 11px; text-transform: uppercase; color: rgba(255,255,255,0.4); letter-spacing: 1px; }
        .nav-link { display: block; padding: 10px 25px; color: rgba(255,255,255,0.8); text-decoration: none; transition: all 0.2s; }
        .nav-link:hover { background: rgba(255,255,255,0.1); color: white; }
        .nav-link .method { display: inline-block; width: 50px; font-size: 11px; font-weight: 600; }
        .nav-link .method.get { color: var(--success); }
        .nav-link .method.post { color: var(--primary); }
        
        /* Main Content */
        .main-content { margin-left: 280px; flex: 1; padding: 40px 60px; max-width: 900px; }
        
        h1 { font-size: 32px; margin-bottom: 10px; }
        h2 { font-size: 24px; margin: 40px 0 15px; padding-top: 30px; border-top: 1px solid #e0e0e0; }
        h3 { font-size: 18px; margin: 25px 0 10px; }
        p { margin-bottom: 15px; color: #555; }
        
        .endpoint-header { display: flex; align-items: center; gap: 15px; margin-bottom: 15px; }
        .method-badge { padding: 6px 14px; border-radius: 4px; font-size: 12px; font-weight: 700; text-transform: uppercase; }
        .method-badge.get { background: #d4edda; color: #155724; }
        .method-badge.post { background: #cce5ff; color: #004085; }
        .endpoint-url { font-family: 'Fira Code', monospace; font-size: 14px; color: #666; }
        
        .param-table { width: 100%; border-collapse: collapse; margin: 15px 0; }
        .param-table th, .param-table td { padding: 12px 15px; text-align: left; border-bottom: 1px solid #e0e0e0; }
        .param-table th { background: #f0f0f0; font-weight: 600; font-size: 13px; }
        .param-table td { font-size: 14px; }
        .param-table code { background: #f5f5f5; padding: 2px 6px; border-radius: 3px; font-family: 'Fira Code', monospace; font-size: 12px; }
        .required { color: var(--danger); font-size: 11px; font-weight: 600; }
        
        .code-block { background: var(--code-bg); color: #d4d4d4; padding: 20px; border-radius: 8px; margin: 15px 0; overflow-x: auto; }
        .code-block pre { font-family: 'Fira Code', monospace; font-size: 13px; line-height: 1.5; margin: 0; }
        .code-block .comment { color: #6a9955; }
        .code-block .string { color: #ce9178; }
        .code-block .key { color: #9cdcfe; }
        .code-block .number { color: #b5cea8; }
        
        .tabs { display: flex; gap: 5px; margin-bottom: -1px; }
        .tab { padding: 10px 20px; background: #e9ecef; border: none; cursor: pointer; border-radius: 6px 6px 0 0; font-size: 13px; }
        .tab.active { background: var(--code-bg); color: white; }
        
        .response-example { margin-top: 15px; }
        .response-label { font-size: 12px; font-weight: 600; color: #666; margin-bottom: 5px; }
        
        .auth-box { background: #fff3cd; border: 1px solid #ffc107; padding: 15px 20px; border-radius: 8px; margin: 20px 0; }
        .auth-box h4 { margin-bottom: 10px; color: #856404; }
        
        @media (max-width: 900px) {
            .sidebar { display: none; }
            .main-content { margin-left: 0; padding: 20px; }
        }
    </style>
    <link rel="icon" type="image/jpeg" href="<?php echo url('assets/images/logo.jpg'); ?>">
</head>
<body>
    <div class="docs-container">
        <!-- Sidebar Navigation -->
        <nav class="sidebar">
            <div class="sidebar-header">
                <h2><?php echo SITE_NAME; ?></h2>
                <span>API Documentation v1</span>
            </div>
            
            <div class="nav-section">Getting Started</div>
            <a href="#introduction" class="nav-link">Introduction</a>
            <a href="#authentication" class="nav-link">Authentication</a>
            <a href="#errors" class="nav-link">Error Handling</a>
            
            <div class="nav-section">Endpoints</div>
            <a href="#balance" class="nav-link"><span class="method get">GET</span> Balance</a>
            <a href="#airtime" class="nav-link"><span class="method post">POST</span> Airtime</a>
            <a href="#data" class="nav-link"><span class="method post">POST</span> Data</a>
            <a href="#cable" class="nav-link"><span class="method post">POST</span> Cable TV</a>
            <a href="#electricity" class="nav-link"><span class="method post">POST</span> Electricity</a>
            <a href="#exam" class="nav-link"><span class="method post">POST</span> Exam Pins</a>
            <a href="#transaction" class="nav-link"><span class="method get">GET</span> Transaction</a>
            
            <div class="nav-section">Resources</div>
            <a href="#plans-data" class="nav-link"><span class="method get">GET</span> Data Plans</a>
            <a href="#plans-cable" class="nav-link"><span class="method get">GET</span> Cable Plans</a>
        </nav>
        
        <!-- Main Documentation -->
        <main class="main-content">
            <h1>API Documentation</h1>
            <p>Integrate <?php echo SITE_NAME; ?> services into your application with our RESTful API.</p>
            
            <!-- Introduction -->
            <h2 id="introduction">Introduction</h2>
            <p>The <?php echo SITE_NAME; ?> API allows you to programmatically purchase airtime, data bundles, pay bills, and more. All requests must be authenticated using your API key.</p>
            
            <h3>Base URL</h3>
            <div class="code-block">
                <pre><?php echo $baseUrl; ?></pre>
            </div>
            
            <!-- Authentication -->
            <h2 id="authentication">Authentication</h2>
            <p>All API requests require authentication using your API key. Include it in the Authorization header. We support both <code>Bearer</code> and <code>Token</code> prefixes.</p>
            
            <div class="code-block">
                <pre>Authorization: Token <span class="string">vtu_your_api_key_here</span></pre>
            </div>
            <p>OR</p>
            <div class="code-block">
                <pre>Authorization: Bearer <span class="string">vtu_your_api_key_here</span></pre>
            </div>
            
            <div class="auth-box">
                <h4>🔑 Get Your API Key</h4>
                <p>Generate your API key from your dashboard at <a href="<?php echo url('user/api-keys.php'); ?>">API Keys page</a>.</p>
            </div>
            
            <!-- Reference Tables -->
            <h2 id="references">Reference Tables</h2>
            <h3>Network IDs</h3>
            <table class="param-table">
                <tr><th>ID</th><th>Network</th></tr>
                <tr><td><code>1</code></td><td>MTN</td></tr>
                <tr><td><code>2</code></td><td>Glo</td></tr>
                <tr><td><code>3</code></td><td>9mobile</td></tr>
                <tr><td><code>4</code></td><td>Airtel</td></tr>
            </table>

            <!-- Errors -->
            <h2 id="errors">Error Handling</h2>
            <p>The API returns consistent error responses:</p>
            
            <div class="code-block">
                <pre>{
    <span class="key">"status"</span>: <span class="string">"error"</span>,
    <span class="key">"message"</span>: <span class="string">"Insufficient balance"</span>,
    <span class="key">"code"</span>: <span class="string">"INSUFFICIENT_FUNDS"</span>
}</pre>
            </div>
            
            <table class="param-table">
                <tr><th>Code</th><th>Description</th></tr>
                <tr><td><code>UNAUTHORIZED</code></td><td>Invalid or missing API key</td></tr>
                <tr><td><code>RATE_LIMIT</code></td><td>Rate limit exceeded (100 req/min)</td></tr>
                <tr><td><code>INSUFFICIENT_FUNDS</code></td><td>Wallet balance too low</td></tr>
                <tr><td><code>VALIDATION_ERROR</code></td><td>Invalid request parameters</td></tr>
                <tr><td><code>PURCHASE_FAILED</code></td><td>Transaction failed at provider</td></tr>
            </table>
            
            <!-- Balance Endpoint -->
            <h2 id="balance">Get Balance</h2>
            <div class="endpoint-header">
                <span class="method-badge get">GET</span>
                <code class="endpoint-url">/balance</code>
            </div>
            <p>Retrieve your current wallet balance.</p>
            
            <div class="response-example">
                <div class="response-label">Response</div>
                <div class="code-block">
                    <pre>{
    <span class="key">"status"</span>: <span class="string">"success"</span>,
    <span class="key">"message"</span>: <span class="string">"Balance retrieved successfully"</span>,
    <span class="key">"data"</span>: {
        <span class="key">"balance"</span>: <span class="string">"5000.00"</span>,
        <span class="key">"currency"</span>: <span class="string">"NGN"</span>
    }
}</pre>
                </div>
            </div>
            
            <!-- Airtime Endpoint -->
            <h2 id="airtime">Purchase Airtime</h2>
            <div class="endpoint-header">
                <span class="method-badge post">POST</span>
                <code class="endpoint-url">/airtime</code>
            </div>
            <p>Purchase airtime for any Nigerian network.</p>
            
            <h3>Parameters</h3>
            <table class="param-table">
                <tr><th>Parameter</th><th>Type</th><th>Description</th></tr>
                <tr><td><code>network</code> <span class="required">required</span></td><td>string|int</td><td>Network code (mtn, glo, etc) or ID (1-4)</td></tr>
                <tr><td><code>amount</code> <span class="required">required</span></td><td>number</td><td>Amount (₦50 - ₦50,000)</td></tr>
                <tr><td><code>mobile_number</code> <span class="required">required</span></td><td>string</td><td>11-digit phone number (alias: <code>phone</code>)</td></tr>
                <tr><td><code>Ported_number</code></td><td>boolean</td><td>Check ported status (true/false)</td></tr>
            </table>
            
            <div class="code-block">
                <pre><span class="comment">// Request</span>
{
    <span class="key">"network"</span>: <span class="number">1</span>,
    <span class="key">"mobile_number"</span>: <span class="string">"08012345678"</span>,
    <span class="key">"amount"</span>: <span class="number">1000</span>,
    <span class="key">"Ported_number"</span>: <span class="key">true</span>
}</pre>
            </div>
            
            <!-- Data Endpoint -->
            <h2 id="data">Purchase Data</h2>
            <div class="endpoint-header">
                <span class="method-badge post">POST</span>
                <code class="endpoint-url">/data</code>
            </div>
            <p>Purchase data bundles. Get plan IDs from the /plans/data endpoint.</p>
            
            <h3>Parameters</h3>
            <table class="param-table">
                <tr><th>Parameter</th><th>Type</th><th>Description</th></tr>
                <tr><td><code>network</code> <span class="required">required</span></td><td>string|int</td><td>Network code (mtn, glo, etc) or ID (1-4)</td></tr>
                <tr><td><code>mobile_number</code> <span class="required">required</span></td><td>string</td><td>11-digit phone number (alias: <code>phone</code>)</td></tr>
                <tr><td><code>plan</code> <span class="required">required</span></td><td>number</td><td>Plan ID from /plans/data (alias: <code>plan_id</code>)</td></tr>
                <tr><td><code>Ported_number</code></td><td>boolean</td><td>Check ported status (true/false)</td></tr>
            </table>
            
            <!-- Cable Endpoint -->
            <h2 id="cable">Cable TV Subscription</h2>
            <div class="endpoint-header">
                <span class="method-badge post">POST</span>
                <code class="endpoint-url">/cable</code>
            </div>
            
            <h3>Parameters</h3>
            <table class="param-table">
                <tr><th>Parameter</th><th>Type</th><th>Description</th></tr>
                <tr><td><code>provider</code> <span class="required">required</span></td><td>string</td><td>dstv, gotv, startimes</td></tr>
                <tr><td><code>smartcard_number</code> <span class="required">required</span></td><td>string</td><td>Smartcard/IUC number</td></tr>
                <tr><td><code>plan_id</code> <span class="required">required</span></td><td>number</td><td>Plan ID from /plans/cable</td></tr>
            </table>
            
            <!-- Electricity Endpoint -->
            <h2 id="electricity">Electricity Bill</h2>
            <div class="endpoint-header">
                <span class="method-badge post">POST</span>
                <code class="endpoint-url">/electricity</code>
            </div>
            
            <h3>Parameters</h3>
            <table class="param-table">
                <tr><th>Parameter</th><th>Type</th><th>Description</th></tr>
                <tr><td><code>disco</code> <span class="required">required</span></td><td>string</td><td>Distribution company (ikeja, eko, abuja, etc.)</td></tr>
                <tr><td><code>meter_number</code> <span class="required">required</span></td><td>string</td><td>Meter number</td></tr>
                <tr><td><code>amount</code> <span class="required">required</span></td><td>number</td><td>Amount (₦500 - ₦100,000)</td></tr>
                <tr><td><code>meter_type</code></td><td>string</td><td>prepaid or postpaid (default: prepaid)</td></tr>
            </table>
            
            <!-- Exam Endpoint -->
            <h2 id="exam">Exam Pins</h2>
            <div class="endpoint-header">
                <span class="method-badge post">POST</span>
                <code class="endpoint-url">/exam</code>
            </div>
            
            <h3>Parameters</h3>
            <table class="param-table">
                <tr><th>Parameter</th><th>Type</th><th>Description</th></tr>
                <tr><td><code>exam_type</code> <span class="required">required</span></td><td>string</td><td>waec, neco, nabteb, jamb</td></tr>
                <tr><td><code>quantity</code></td><td>number</td><td>Number of pins (1-10, default: 1)</td></tr>
            </table>
            
            <!-- Transaction Endpoint -->
            <h2 id="transaction">Check Transaction</h2>
            <div class="endpoint-header">
                <span class="method-badge get">GET</span>
                <code class="endpoint-url">/transaction/{reference}</code>
            </div>
            <p>Check the status of a transaction by its reference number.</p>
            
            <!-- Data Plans -->
            <h2 id="plans-data">List Data Plans</h2>
            <div class="endpoint-header">
                <span class="method-badge get">GET</span>
                <code class="endpoint-url">/plans/data</code>
            </div>
            <p>Get all available data plans. Filter by network with <code>?network=mtn</code></p>
            
            <!-- Cable Plans -->
            <h2 id="plans-cable">List Cable Plans</h2>
            <div class="endpoint-header">
                <span class="method-badge get">GET</span>
                <code class="endpoint-url">/plans/cable</code>
            </div>
            <p>Get all available cable TV plans. Filter by provider with <code>?provider=dstv</code></p>
            
        </main>
    </div>
</body>
</html>
