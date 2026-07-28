<?php

declare(strict_types=1);

/**
 * Reseller API developer documentation (embedded on api-keys page).
 *
 * @var string $apiBase  e.g. https://azamanisub.com.ng/api/v1
 */

$apiBase  = rtrim(BASE_URL, '/') . '/api/v1';
$pkSample = 'pk_YOUR_PUBLIC_KEY';
$skSample = 'sk_YOUR_SECRET_KEY';

if (!empty($keys) && is_array($keys)) {
    foreach ($keys as $docKey) {
        if (!empty($docKey['is_active']) && !empty($docKey['public_key'])) {
            $pkSample = (string) $docKey['public_key'];
            break;
        }
    }
}

$networkRows = [
    ['id' => 1, 'slug' => 'mtn',      'name' => 'MTN'],
    ['id' => 2, 'slug' => 'glo',      'name' => 'Glo'],
    ['id' => 3, 'slug' => '9mobile',  'name' => '9mobile'],
    ['id' => 4, 'slug' => 'airtel',   'name' => 'Airtel'],
];

/** @param array<int, array{0: string, 1: string, 2: string, 3: string}> $rows */
$paramTable = static function (array $rows): void {
    echo '<div class="api-doc-table-wrap"><table class="api-doc-table"><thead><tr>';
    echo '<th>Parameter</th><th>Type</th><th>Required</th><th>Description</th>';
    echo '</tr></thead><tbody>';
    foreach ($rows as [$name, $type, $req, $desc]) {
        echo '<tr><td><code>' . e($name) . '</code></td><td>' . e($type) . '</td><td>' . e($req) . '</td><td>' . e($desc) . '</td></tr>';
    }
    echo '</tbody></table></div>';
};

$codeBlock = static function (string $code, string $label = 'Copy'): void {
    echo '<div class="api-doc-code"><div class="api-doc-code__head"><span>' . e($label) . '</span>';
    echo '<button type="button" class="api-doc-copy" data-api-copy>Copy</button></div>';
    echo '<pre><code>' . e($code) . '</code></pre></div>';
};
?>
<section class="api-docs glass-card p-6 mt-8" id="api-developer-docs">
    <div class="api-doc-header">
        <h2 class="text-xl font-bold text-slate-800">Developer API Documentation</h2>
        <p class="text-sm text-slate-500 mt-1">Integrate VTU purchases using your API keys. All requests return JSON.</p>
    </div>

    <nav class="api-doc-nav" aria-label="API sections">
        <a href="#api-base">Base Info</a>
        <a href="#api-balance">Balance</a>
        <a href="#api-wallet">Wallet</a>
        <a href="#api-plans">Plans</a>
        <a href="#api-data">Data</a>
        <a href="#api-airtime">Airtime</a>
        <a href="#api-cable">Cable</a>
        <a href="#api-cable-verify">Cable Verify</a>
        <a href="#api-electricity">Electricity</a>
        <a href="#api-electricity-verify">Electricity Verify</a>
        <a href="#api-exam">Exam PINs</a>
        <a href="#api-transactions">Transactions</a>
        <a href="#api-response">Response Format</a>
        <a href="#api-plans-catalog">Plan Tables</a>
    </nav>

    <article class="api-doc-section" id="api-base">
        <h3 class="api-doc-title">Base Information</h3>
        <div class="api-doc-table-wrap">
            <table class="api-doc-table api-doc-table--kv">
                <tbody>
                    <tr><th>Base URL</th><td><code><?= e($apiBase) ?></code></td></tr>
                    <tr>
                        <th>Authentication</th>
                        <td>
                            <code>X-Public-Key: <?= e($pkSample) ?></code><br>
                            <code>X-Secret-Key: <?= e($skSample) ?></code>
                            <p class="text-xs text-slate-500 mt-2">Include both headers on every request. Alternative: <code>Authorization: Basic base64(public_key:secret_key)</code> or JSON body <code>public_key</code> + <code>secret_key</code>.</p>
                        </td>
                    </tr>
                    <tr><th>Content Type</th><td><code>Content-Type: application/json</code></td></tr>
                    <tr><th>Pricing</th><td>API key requests use wholesale <code>api_price</code> on plans. Transaction PIN is <strong>not</strong> required for API key auth.</td></tr>
                    <tr><th>Rate limit</th><td>120 requests/minute per IP; per-key limit from your key settings (default 100/min).</td></tr>
                </tbody>
            </table>
        </div>

        <h4 class="api-doc-subtitle">Network reference</h4>
        <p class="text-sm text-slate-600 mb-3">Use the <code>network</code> slug in requests. Integer IDs are accepted as aliases on some integrations.</p>
        <div class="api-doc-table-wrap">
            <table class="api-doc-table">
                <thead><tr><th>ID</th><th>Slug</th><th>Name</th></tr></thead>
                <tbody>
                    <?php foreach ($networkRows as $n): ?>
                    <tr>
                        <td><?= (int) $n['id'] ?></td>
                        <td><code><?= e($n['slug']) ?></code></td>
                        <td><?= e($n['name']) ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </article>

    <article class="api-doc-section" id="api-balance">
        <div class="api-doc-endpoint">
            <span class="api-doc-method api-doc-method--get">GET</span>
            <code class="api-doc-url"><?= e($apiBase) ?>/balance</code>
        </div>
        <p class="api-doc-desc">Get your current wallet balance.</p>
        <?php $codeBlock(<<<CURL
curl -X GET "{$apiBase}/balance" \\
  -H "X-Public-Key: {$pkSample}" \\
  -H "X-Secret-Key: {$skSample}" \\
  -H "Content-Type: application/json"
CURL, 'Example cURL Request'); ?>
        <h4 class="api-doc-subtitle">Example Response (Success)</h4>
        <?php $codeBlock(<<<'JSON'
{
  "success": true,
  "message": "Balance retrieved.",
  "code": 200,
  "balance": "10000.00"
}
JSON, 'Copy'); ?>
    </article>

    <article class="api-doc-section" id="api-wallet">
        <div class="api-doc-endpoint">
            <span class="api-doc-method api-doc-method--get">GET</span>
            <code class="api-doc-url"><?= e($apiBase) ?>/wallet</code>
        </div>
        <p class="api-doc-desc">Wallet balance and virtual account numbers for bank transfer funding.</p>
        <?php $codeBlock(<<<CURL
curl -X GET "{$apiBase}/wallet" \\
  -H "X-Public-Key: {$pkSample}" \\
  -H "X-Secret-Key: {$skSample}"
CURL, 'Example cURL Request'); ?>
        <h4 class="api-doc-subtitle">Example Response (Success)</h4>
        <?php $codeBlock(<<<'JSON'
{
  "success": true,
  "message": "Wallet details retrieved.",
  "code": 200,
  "balance": "10000.00",
  "accounts": [
    {
      "bank_name": "Wema Bank",
      "account_number": "1234567890",
      "account_name": "VTU / John Doe"
    }
  ],
  "kyc_required": false
}
JSON, 'Copy'); ?>
    </article>

    <article class="api-doc-section" id="api-plans">
        <div class="api-doc-endpoint">
            <span class="api-doc-method api-doc-method--get">GET</span>
            <code class="api-doc-url"><?= e($apiBase) ?>/plans</code>
        </div>
        <p class="api-doc-desc">List available plans. Prices returned are your wholesale API prices.</p>
        <?php $paramTable([
            ['type', 'string', 'Yes', 'Plan category: data, cable, or exam'],
            ['network', 'string', 'For data', 'Network slug when type=data (e.g. mtn, glo)'],
            ['provider', 'string', 'No', 'Filter cable plans (e.g. dstv, gotv, startimes)'],
        ]); ?>
        <?php $codeBlock(<<<CURL
curl -X GET "{$apiBase}/plans?type=data&network=mtn" \\
  -H "X-Public-Key: {$pkSample}" \\
  -H "X-Secret-Key: {$skSample}"
CURL, 'Example cURL â€” Data plans'); ?>
        <?php $codeBlock(<<<CURL
curl -X GET "{$apiBase}/plans?type=cable&provider=dstv" \\
  -H "X-Public-Key: {$pkSample}" \\
  -H "X-Secret-Key: {$skSample}"
CURL, 'Example cURL â€” Cable plans'); ?>
        <h4 class="api-doc-subtitle">Example Response (Success)</h4>
        <?php $codeBlock(<<<'JSON'
{
  "success": true,
  "message": "Plans retrieved.",
  "code": 200,
  "count": 2,
  "plans": [
    {
      "id": 1,
      "name": "1GB â€” 30 Days",
      "network": "mtn",
      "size": "1GB",
      "validity": "30 Days",
      "price": 280.00,
      "category": "direct"
    }
  ]
}
JSON, 'Copy'); ?>
    </article>

    <article class="api-doc-section" id="api-data">
        <div class="api-doc-endpoint">
            <span class="api-doc-method api-doc-method--post">POST</span>
            <code class="api-doc-url"><?= e($apiBase) ?>/data</code>
        </div>
        <p class="api-doc-desc">Purchase data bundles for any network.</p>
        <?php $paramTable([
            ['network', 'string', 'Yes', 'Network slug: mtn, glo, 9mobile, airtel (or name e.g. MTN)'],
            ['phone', 'string', 'Yes', '11-digit phone number (e.g. 08012345678). Alias: mobile_number'],
            ['plan_id', 'integer', 'Yes', 'Plan ID from GET /plans?type=data&network=... Alias: plan'],
        ]); ?>
        <?php $codeBlock(<<<CURL
curl -X POST "{$apiBase}/data" \\
  -H "X-Public-Key: {$pkSample}" \\
  -H "X-Secret-Key: {$skSample}" \\
  -H "Content-Type: application/json" \\
  -d '{
    "network": "mtn",
    "phone": "08012345678",
    "plan_id": 1
  }'
CURL, 'Example cURL Request'); ?>
        <h4 class="api-doc-subtitle">Example Response (Success)</h4>
        <?php $codeBlock(<<<'JSON'
{
  "success": true,
  "message": "Data purchase successful.",
  "code": 200,
  "reference": "VTU-20260610-ABC123",
  "status": "success",
  "transaction_id": 456,
  "wallet_balance": 9500.00,
  "summary": [
    { "label": "Network", "value": "MTN" },
    { "label": "Phone", "value": "08012345678" },
    { "label": "Amount", "value": "₦500.00" }
  ]
}
JSON, 'Copy'); ?>
        <h4 class="api-doc-subtitle">Example Response (Error)</h4>
        <?php $codeBlock(<<<'JSON'
{
  "success": false,
  "message": "Insufficient balance.",
  "code": 402
}
JSON, 'Copy'); ?>
    </article>

    <article class="api-doc-section" id="api-airtime">
        <div class="api-doc-endpoint">
            <span class="api-doc-method api-doc-method--post">POST</span>
            <code class="api-doc-url"><?= e($apiBase) ?>/airtime</code>
        </div>
        <p class="api-doc-desc">Purchase airtime (VTU) for any network. Minimum amount: ₦50.</p>
        <?php $paramTable([
            ['network', 'string', 'Yes', 'Network: MTN, Airtel, Glo, 9mobile (or slug)'],
            ['phone', 'string', 'Yes', '11-digit phone number. Alias: mobile_number'],
            ['amount', 'number', 'Yes', 'Face value in Naira (minimum 50)'],
        ]); ?>
        <?php $codeBlock(<<<CURL
curl -X POST "{$apiBase}/airtime" \\
  -H "X-Public-Key: {$pkSample}" \\
  -H "X-Secret-Key: {$skSample}" \\
  -H "Content-Type: application/json" \\
  -d '{
    "network": "MTN",
    "phone": "08012345678",
    "amount": 1000
  }'
CURL, 'Example cURL Request'); ?>
        <h4 class="api-doc-subtitle">Example Response (Success)</h4>
        <?php $codeBlock(<<<'JSON'
{
  "success": true,
  "message": "Airtime purchase successful.",
  "code": 200,
  "reference": "VTU-20260610-XYZ789",
  "status": "success",
  "transaction_id": 457,
  "wallet_balance": 9000.00
}
JSON, 'Copy'); ?>
    </article>

    <article class="api-doc-section" id="api-cable">
        <div class="api-doc-endpoint">
            <span class="api-doc-method api-doc-method--post">POST</span>
            <code class="api-doc-url"><?= e($apiBase) ?>/cable</code>
        </div>
        <p class="api-doc-desc">Subscribe cable TV (DSTV, GOTV, STARTIMES, etc.).</p>
        <?php $paramTable([
            ['plan_id', 'integer', 'Yes', 'Cable plan ID from GET /plans?type=cable'],
            ['smartcard', 'string', 'Yes', 'Smartcard / IUC number. Alias: smartcard_number'],
            ['phone', 'string', 'No', 'Contact phone; defaults to smartcard if omitted'],
        ]); ?>
        <?php $codeBlock(<<<CURL
curl -X POST "{$apiBase}/cable" \\
  -H "X-Public-Key: {$pkSample}" \\
  -H "X-Secret-Key: {$skSample}" \\
  -H "Content-Type: application/json" \\
  -d '{
    "plan_id": 123,
    "smartcard": "1234567890",
    "phone": "08012345678"
  }'
CURL, 'Example cURL Request'); ?>
        <h4 class="api-doc-subtitle">Example Response (Success)</h4>
        <?php $codeBlock(<<<'JSON'
{
  "success": true,
  "message": "Cable purchase successful.",
  "code": 200,
  "reference": "VTU-20260610-CAB456",
  "status": "success",
  "transaction_id": 458,
  "wallet_balance": 8500.00
}
JSON, 'Copy'); ?>
        <h4 class="api-doc-subtitle">Example Response (Error)</h4>
        <?php $codeBlock(<<<'JSON'
{
  "success": false,
  "message": "Insufficient balance.",
  "code": 402
}
JSON, 'Copy'); ?>

        <div class="api-doc-endpoint mt-8" id="api-cable-verify">
            <span class="api-doc-method api-doc-method--post">POST</span>
            <code class="api-doc-url"><?= e($apiBase) ?>/cable/verify</code>
        </div>
        <p class="api-doc-desc">Verify a smartcard number before purchase.</p>
        <?php $paramTable([
            ['smartcard', 'string', 'Yes', 'Smartcard / IUC number. Alias: smartcard_number'],
            ['provider', 'string', 'Yes', 'Provider: DSTV, GOTV, STARTIMES, SHOWMAX, etc.'],
            ['plan_id', 'integer', 'No', 'Optional cable plan ID for provider routing'],
        ]); ?>
        <?php $codeBlock(<<<CURL
curl -X POST "{$apiBase}/cable/verify" \\
  -H "X-Public-Key: {$pkSample}" \\
  -H "X-Secret-Key: {$skSample}" \\
  -H "Content-Type: application/json" \\
  -d '{
    "smartcard": "1234567890",
    "provider": "DSTV"
  }'
CURL, 'Example cURL Request'); ?>
        <h4 class="api-doc-subtitle">Example Response (Success)</h4>
        <?php $codeBlock(<<<'JSON'
{
  "success": true,
  "message": "Smartcard verified successfully.",
  "code": 200,
  "customer_name": "John Doe",
  "customer_number": "1234567890"
}
JSON, 'Copy'); ?>
    </article>

    <article class="api-doc-section" id="api-electricity">
        <div class="api-doc-endpoint">
            <span class="api-doc-method api-doc-method--post">POST</span>
            <code class="api-doc-url"><?= e($apiBase) ?>/electricity</code>
        </div>
        <p class="api-doc-desc">Purchase electricity token for prepaid or postpaid meters.</p>
        <?php $paramTable([
            ['service_id', 'string', 'Yes', 'Disco service ID (e.g. ikedc, ekedc, kedco). Alias: provider_code'],
            ['meter_number', 'string', 'Yes', 'Meter number (10â€“20 characters)'],
            ['meter_type', 'string', 'Yes', 'prepaid or postpaid (default: prepaid)'],
            ['amount', 'number', 'Yes', 'Purchase amount in Naira'],
            ['phone', 'string', 'Yes', '11-digit contact phone number'],
        ]); ?>
        <?php $codeBlock(<<<CURL
curl -X POST "{$apiBase}/electricity" \\
  -H "X-Public-Key: {$pkSample}" \\
  -H "X-Secret-Key: {$skSample}" \\
  -H "Content-Type: application/json" \\
  -d '{
    "service_id": "ikedc",
    "meter_number": "12345678901",
    "meter_type": "prepaid",
    "amount": 1000,
    "phone": "08012345678"
  }'
CURL, 'Example cURL Request'); ?>
        <h4 class="api-doc-subtitle">Example Response (Success)</h4>
        <?php $codeBlock(<<<'JSON'
{
  "success": true,
  "message": "Electricity purchase successful.",
  "code": 200,
  "reference": "VTU-20260610-ELE789",
  "status": "success",
  "transaction_id": 459,
  "token": "1234-5678-9012-3456-7890",
  "wallet_balance": 8000.00
}
JSON, 'Copy'); ?>
        <h4 class="api-doc-subtitle">Example Response (Error)</h4>
        <?php $codeBlock(<<<'JSON'
{
  "success": false,
  "message": "Invalid meter number or provider.",
  "code": 422
}
JSON, 'Copy'); ?>

        <div class="api-doc-endpoint mt-8" id="api-electricity-verify">
            <span class="api-doc-method api-doc-method--post">POST</span>
            <code class="api-doc-url"><?= e($apiBase) ?>/electricity/verify</code>
        </div>
        <p class="api-doc-desc">Validate a meter number before purchase.</p>
        <?php $paramTable([
            ['service_id', 'string', 'Yes*', 'Disco code (e.g. ikedc). Alias: provider_code'],
            ['meter_number', 'string', 'Yes', 'Meter number (10â€“20 characters)'],
            ['meter_type', 'string', 'Yes', 'prepaid or postpaid'],
            ['plan_id', 'integer', 'Yes*', 'Electricity plan ID (alternative to service_id)'],
        ]); ?>
        <?php $codeBlock(<<<CURL
curl -X POST "{$apiBase}/electricity/verify" \\
  -H "X-Public-Key: {$pkSample}" \\
  -H "X-Secret-Key: {$skSample}" \\
  -H "Content-Type: application/json" \\
  -d '{
    "service_id": "ikedc",
    "meter_number": "12345678901",
    "meter_type": "prepaid"
  }'
CURL, 'Example cURL Request'); ?>
        <h4 class="api-doc-subtitle">Example Response (Success)</h4>
        <?php $codeBlock(<<<'JSON'
{
  "success": true,
  "message": "Meter validated successfully.",
  "code": 200,
  "customer_name": "John Doe",
  "customer_address": "123 Main Street",
  "tariff_class": "R2",
  "meter_number": "12345678901"
}
JSON, 'Copy'); ?>
    </article>

    <article class="api-doc-section" id="api-exam">
        <div class="api-doc-endpoint">
            <span class="api-doc-method api-doc-method--post">POST</span>
            <code class="api-doc-url"><?= e($apiBase) ?>/exam</code>
        </div>
        <p class="api-doc-desc">Purchase exam PINs (WAEC, NECO, NABTEB, etc.).</p>
        <?php $paramTable([
            ['plan_id', 'integer', 'Yes', 'Exam plan ID from GET /plans?type=exam'],
            ['phone', 'string', 'Yes', '11-digit phone number for delivery'],
            ['quantity', 'integer', 'Yes', 'Number of PINs (minimum 1)'],
        ]); ?>
        <?php $codeBlock(<<<CURL
curl -X POST "{$apiBase}/exam" \\
  -H "X-Public-Key: {$pkSample}" \\
  -H "X-Secret-Key: {$skSample}" \\
  -H "Content-Type: application/json" \\
  -d '{
    "plan_id": 5,
    "phone": "08012345678",
    "quantity": 1
  }'
CURL, 'Example cURL Request'); ?>
        <h4 class="api-doc-subtitle">Example Response (Success)</h4>
        <?php $codeBlock(<<<'JSON'
{
  "success": true,
  "message": "Exam PIN purchase successful.",
  "code": 200,
  "reference": "VTU-20260610-EXM321",
  "status": "success",
  "transaction_id": 460,
  "pin": "123456789012",
  "wallet_balance": 7500.00
}
JSON, 'Copy'); ?>
    </article>

    <article class="api-doc-section" id="api-transactions">
        <div class="api-doc-endpoint">
            <span class="api-doc-method api-doc-method--get">GET</span>
            <code class="api-doc-url"><?= e($apiBase) ?>/transactions</code>
        </div>
        <p class="api-doc-desc">List your recent transactions.</p>
        <?php $paramTable([
            ['limit', 'integer', 'No', 'Max rows (1â€“100, default 50)'],
            ['offset', 'integer', 'No', 'Pagination offset (default 0)'],
        ]); ?>
        <?php $codeBlock(<<<CURL
curl -X GET "{$apiBase}/transactions?limit=20&offset=0" \\
  -H "X-Public-Key: {$pkSample}" \\
  -H "X-Secret-Key: {$skSample}"
CURL, 'Example cURL Request'); ?>

        <div class="api-doc-endpoint mt-6">
            <span class="api-doc-method api-doc-method--get">GET</span>
            <code class="api-doc-url"><?= e($apiBase) ?>/transaction</code>
        </div>
        <p class="api-doc-desc">Get a single transaction by reference or ID.</p>
        <?php $paramTable([
            ['reference', 'string', 'One required', 'Transaction reference (e.g. VTU-20260610-ABC123)'],
            ['id', 'integer', 'One required', 'Internal transaction ID'],
        ]); ?>
        <?php $codeBlock(<<<CURL
curl -X GET "{$apiBase}/transaction?reference=VTU-20260610-ABC123" \\
  -H "X-Public-Key: {$pkSample}" \\
  -H "X-Secret-Key: {$skSample}"
CURL, 'Example cURL Request'); ?>
    </article>

    <article class="api-doc-section" id="api-response">
        <h3 class="api-doc-title">Response Format</h3>
        <p class="text-sm text-slate-600 mb-4">All endpoints return JSON with <code>success</code>, <code>message</code>, and <code>code</code> fields.</p>
        <div class="api-doc-table-wrap">
            <table class="api-doc-table">
                <thead><tr><th>HTTP Code</th><th>Meaning</th></tr></thead>
                <tbody>
                    <tr><td><code>200</code></td><td>Success</td></tr>
                    <tr><td><code>202</code></td><td>Purchase accepted â€” processing (wallet charged)</td></tr>
                    <tr><td><code>401</code></td><td>Invalid or missing API credentials</td></tr>
                    <tr><td><code>402</code></td><td>Insufficient wallet balance</td></tr>
                    <tr><td><code>422</code></td><td>Validation error or purchase failed</td></tr>
                    <tr><td><code>429</code></td><td>Rate limit exceeded</td></tr>
                </tbody>
            </table>
        </div>
        <h4 class="api-doc-subtitle">Standard envelope</h4>
        <?php $codeBlock(<<<'JSON'
{
  "success": true,
  "message": "Human-readable message",
  "code": 200
}
JSON, 'Copy'); ?>
    </article>
</section>
