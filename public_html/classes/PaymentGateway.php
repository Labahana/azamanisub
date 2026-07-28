<?php
/**
 * PaymentGateway Class
 *
 * Virtual account wallet funding (Monnify, Payvessel, PaymentPoint).
 */

defined('APP_RUNNING') or die('Direct access forbidden');

class PaymentGateway {
    private $pdo;

    public function __construct() {
        $this->pdo = Database::getInstance()->getConnection();
    }

    public function getActiveGateway() {
        $stmt = $this->pdo->prepare("SELECT * FROM payment_gateways WHERE status = 'active' ORDER BY id ASC LIMIT 1");
        $stmt->execute();
        return $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
    }

    public function getGatewayByName($name) {
        $stmt = $this->pdo->prepare('SELECT * FROM payment_gateways WHERE name = ? LIMIT 1');
        $stmt->execute([$name]);
        return $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
    }

    public function getAllGateways() {
        return $this->pdo->query('SELECT * FROM payment_gateways ORDER BY id ASC')->fetchAll(PDO::FETCH_ASSOC);
    }

    public static function userHasKyc(array $user) {
        return !empty($user['bvn']) || !empty($user['nin']);
    }

    public static function gatewayRequiresKyc($name) {
        return $name === 'monnify';
    }

    /**
     * @return array{idType: string, idNumber: string}|null
     */
    public static function resolveKycCredentials(array $user) {
        if (!empty($user['bvn']) && preg_match('/^\d{11}$/', (string) $user['bvn'])) {
            return ['idType' => 'bvn', 'idNumber' => (string) $user['bvn']];
        }
        if (!empty($user['nin']) && preg_match('/^\d{11}$/', (string) $user['nin'])) {
            return ['idType' => 'nin', 'idNumber' => (string) $user['nin']];
        }
        return null;
    }

    private function anyKycGatewayConfigured() {
        foreach (['monnify', 'paymentpoint'] as $name) {
            if ($this->getGatewayByName($name)) {
                return true;
            }
        }
        return false;
    }

    /**
     * @return array{success: bool, message?: string}
     */
    public function saveUserKyc($userId, $idType, $idNumber) {
        $idType = strtolower(trim((string) $idType));
        $idNumber = sanitize_id_number($idNumber);

        if (!in_array($idType, ['bvn', 'nin'], true)) {
            return ['success' => false, 'message' => 'Select either BVN or NIN.'];
        }
        if (!preg_match('/^\d{11}$/', $idNumber)) {
            return ['success' => false, 'message' => strtoupper($idType) . ' must be exactly 11 digits.'];
        }

        if (!users_kyc_ready($this->pdo)) {
            return [
                'success' => false,
                'message' => 'Identity verification is not available yet. The KYC database columns (bvn, nin) are missing — contact support or run the KYC migration.',
            ];
        }

        $sql = 'SELECT ' . users_select_columns($this->pdo, ['bvn', 'nin', 'virtual_account_number'])
            . ' FROM users WHERE id = ? LIMIT 1';
        $stmt = $this->pdo->prepare($sql);
        try {
            $stmt->execute([(int) $userId]);
            $existing = $stmt->fetch(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log('saveUserKyc lookup failed: ' . $e->getMessage());
            return [
                'success' => false,
                'message' => 'Identity verification is not available yet. Please contact support.',
            ];
        }

        if (!$existing) {
            return ['success' => false, 'message' => 'User not found.'];
        }
        if (!empty($existing['virtual_account_number'])) {
            return ['success' => false, 'message' => 'Identity cannot be changed after your funding account is created.'];
        }

        $bvn = $idType === 'bvn' ? $idNumber : null;
        $nin = $idType === 'nin' ? $idNumber : null;

        $update = $this->pdo->prepare(
            'UPDATE users SET bvn = ?, nin = ?, kyc_submitted_at = NOW() WHERE id = ?'
        );
        try {
            $update->execute([$bvn, $nin, (int) $userId]);
        } catch (PDOException $e) {
            error_log('saveUserKyc update failed: ' . $e->getMessage());
            return [
                'success' => false,
                'message' => 'Could not save identity details. The KYC database migration may be missing.',
            ];
        }

        return ['success' => true];
    }

    /**
     * @param array<string, mixed> $user
     * @return array<string, mixed>
     */
    public function getOrGenerateVirtualAccount($user) {
        if (!empty($user['virtual_account_number'])) {
            return $this->buildAccountResponse($user);
        }

        $gateway = $this->getActiveGateway();
        if (!$gateway) {
            return [
                'success' => false,
                'code' => 'no_gateway',
                'message' => 'No active payment gateway. Please contact support.',
                'gateway_inactive' => $this->anyKycGatewayConfigured() || $this->getGatewayByName('paymentpoint') !== null,
            ];
        }

        if (self::gatewayRequiresKyc((string) $gateway['name']) && !self::userHasKyc($user)) {
            return [
                'success' => false,
                'code' => 'kyc_required',
                'message' => 'Verify your identity with BVN or NIN to generate your funding account.',
                'gateway_inactive' => false,
            ];
        }

        $name = (string) $gateway['name'];
        if ($name === 'monnify') {
            $result = $this->generateMonnifyAccount($user, $gateway);
        } elseif ($name === 'payvessel') {
            $result = $this->generatePayvesselAccount($user, $gateway);
        } elseif ($name === 'paymentpoint') {
            $result = $this->generatePaymentPointAccount($user, $gateway);
        } else {
            return [
                'success' => false,
                'code' => 'unsupported',
                'message' => 'Virtual account generation is not supported for ' . ($gateway['title'] ?? $name),
            ];
        }

        if (empty($result['success']) && self::userHasKyc($user) && empty($user['virtual_account_number'])) {
            $result['code'] = $result['code'] ?? 'va_failed';
        }

        return $result;
    }

    private function generatePayvesselAccount($user, $config) {
        $baseUrl = rtrim((string) ($config['base_url'] ?? 'https://api.payvessel.com'), '/');
        $url = $baseUrl . '/api/v2/wallets/create';

        $data = [
            'customer_id' => 'USER_' . $user['id'],
            'currency' => 'NGN',
            'wallet_type' => 'personal',
            'label' => 'Wallet for ' . ($user['first_name'] ?? 'User'),
            'customer_info' => [
                'first_name' => (string) ($user['first_name'] ?? ''),
                'last_name' => (string) ($user['last_name'] ?? ''),
                'email' => (string) ($user['email'] ?? ''),
                'phone' => (string) ($user['phone'] ?? ''),
            ],
        ];

        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => json_encode($data),
            CURLOPT_HTTPHEADER => [
                'Authorization: Bearer ' . ($config['secret_key'] ?? ''),
                'Content-Type: application/json',
                'Idempotency-Key: ' . uniqid('pv_', true),
            ],
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => 30,
        ]);
        $response = curl_exec($ch);
        $httpCode = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        $result = json_decode((string) $response, true);
        if (!in_array($httpCode, [200, 201], true) || empty($result['status'])) {
            error_log('Payvessel wallet create failed: ' . $response);
            return ['success' => false, 'message' => 'Failed to create Payvessel wallet.'];
        }

        $accountData = $result['data'] ?? [];
        $bankName = (string) ($accountData['bank_name'] ?? 'Payvessel Bank');
        $accountNumber = (string) ($accountData['account_number'] ?? $accountData['wallet_id'] ?? '');
        $accountName = (string) ($accountData['account_name'] ?? trim(($user['first_name'] ?? '') . ' ' . ($user['last_name'] ?? '')));

        if ($accountNumber === '') {
            return ['success' => false, 'message' => 'Payvessel returned no account number.'];
        }

        $allAccounts = [[
            'bank_name' => $bankName,
            'account_number' => $accountNumber,
            'account_name' => $accountName,
        ]];

        $this->saveVirtualAccount((int) $user['id'], [
            'bank_name' => $bankName,
            'account_number' => $accountNumber,
            'account_name' => $accountName,
            'provider' => 'payvessel',
        ], $allAccounts);

        return [
            'success' => true,
            'bank_name' => $bankName,
            'account_number' => $accountNumber,
            'account_name' => $accountName,
            'provider' => 'payvessel',
            'all_accounts' => $allAccounts,
        ];
    }

    private function generateMonnifyAccount($user, $config) {
        $accessToken = $this->getMonnifyToken($config);
        if (!$accessToken) {
            return ['success' => false, 'message' => 'Failed to authenticate with Monnify.'];
        }

        $kyc = self::resolveKycCredentials($user);
        if (!$kyc) {
            return [
                'success' => false,
                'code' => 'kyc_required',
                'message' => 'BVN or NIN is required to create a Monnify virtual account.',
            ];
        }

        $baseUrl = rtrim((string) ($config['base_url'] ?? 'https://api.monnify.com'), '/');
        $url = $baseUrl . '/api/v2/bank-transfer/reserved-accounts';

        $accountReference = !empty($user['monnify_account_reference'])
            ? (string) $user['monnify_account_reference']
            : 'VTU_USER_' . $user['id'];

        $customerName = trim(($user['first_name'] ?? '') . ' ' . ($user['last_name'] ?? ''));
        $payload = [
            'accountReference' => $accountReference,
            'accountName' => $customerName,
            'currencyCode' => 'NGN',
            'contractCode' => (string) ($config['contract_code'] ?? ''),
            'customerEmail' => (string) ($user['email'] ?? ''),
            'customerName' => $customerName,
            'getAllAvailableBanks' => true,
        ];

        if ($kyc['idType'] === 'bvn') {
            $payload['bvn'] = $kyc['idNumber'];
        } else {
            $payload['nin'] = $kyc['idNumber'];
        }

        $result = $this->curlJsonPost($url, $payload, [
            'Authorization: Bearer ' . $accessToken,
            'Content-Type: application/json',
        ]);

        $accounts = $result['body']['responseBody']['accounts'] ?? [];
        if (
            ($result['http_code'] ?? 0) === 200
            && !empty($result['body']['requestSuccessful'])
            && is_array($accounts)
            && !empty($accounts[0]['accountNumber'])
        ) {
            $allAccounts = $this->mapProviderAccounts($accounts, 'bankName', 'accountNumber', 'accountName');
            $primary = $allAccounts[0];

            $this->saveVirtualAccount((int) $user['id'], [
                'bank_name' => $primary['bank_name'],
                'account_number' => $primary['account_number'],
                'account_name' => $primary['account_name'],
                'provider' => 'monnify',
            ], $allAccounts, $accountReference);

            return [
                'success' => true,
                'bank_name' => $primary['bank_name'],
                'account_number' => $primary['account_number'],
                'account_name' => $primary['account_name'],
                'provider' => 'monnify',
                'all_accounts' => $allAccounts,
            ];
        }

        $message = (string) ($result['body']['responseMessage'] ?? 'Failed to reserve Monnify account.');
        error_log('Monnify reserve account failed: ' . ($result['raw'] ?? $message));

        return ['success' => false, 'message' => $message];
    }

    private function generatePaymentPointAccount($user, $config) {
        $kyc = self::resolveKycCredentials($user);

        $phone = normalize_nigerian_phone((string) ($user['phone'] ?? ''));
        if ($phone === '') {
            return ['success' => false, 'message' => 'Phone number is required for PaymentPoint. Update your profile first.'];
        }

        $customerName = trim(($user['first_name'] ?? '') . ' ' . ($user['last_name'] ?? ''));
        if ($customerName === '') {
            $customerName = 'Customer ' . (int) ($user['id'] ?? 0);
        }

        $businessId = trim((string) ($config['contract_code'] ?? ''));
        if ($businessId === '') {
            return ['success' => false, 'message' => 'PaymentPoint Business ID is not configured. Set it in Admin → Payment Gateways → PaymentPoint (field: Business ID).'];
        }

        $apiKey = trim((string) ($config['api_key'] ?? ''));
        $secretKey = trim((string) ($config['secret_key'] ?? ''));
        if ($apiKey === '' || $secretKey === '') {
            return ['success' => false, 'message' => 'PaymentPoint API key and secret are not configured.'];
        }

        $businessIdError = $this->validatePaymentPointBusinessId($businessId, $apiKey, $secretKey);
        if ($businessIdError !== null) {
            return ['success' => false, 'message' => $businessIdError];
        }

        $baseUrl = rtrim((string) ($config['base_url'] ?? 'https://api.paymentpoint.co'), '/');
        $url = $baseUrl . '/api/v1/createVirtualAccount';

        $headers = [
            'Authorization: Bearer ' . $secretKey,
            'Content-Type: application/json',
            'api-key: ' . $apiKey,
        ];

        $basePayload = [
            'email' => paymentpoint_customer_email($user),
            'name' => $customerName,
            'phoneNumber' => $phone,
            'bankCode' => ['20946', '20897'],
            'businessId' => $businessId,
        ];

        if ($kyc) {
            $basePayload['idType'] = $kyc['idType'];
            $basePayload['idNumber'] = $kyc['idNumber'];
        }

        // Try both banks together, then each bank individually if reserved accounts fail.
        $bankAttempts = [
            ['20946', '20897'],
            ['20946'],
            ['20897'],
        ];

        $allAccounts = [];
        $lastBody = null;
        $lastHttpCode = 0;
        $lastRaw = '';

        foreach ($bankAttempts as $bankCodes) {
            $payload = $basePayload;
            $payload['bankCode'] = $bankCodes;

            $result = $this->curlJsonPost($url, $payload, $headers);
            $body = $result['body'] ?? [];
            $lastBody = is_array($body) ? $body : null;
            $lastHttpCode = (int) ($result['http_code'] ?? 0);
            $lastRaw = (string) ($result['raw'] ?? '');

            if (!$this->isPaymentPointHttpSuccess($result) || !$this->isPaymentPointBodySuccess($body)) {
                continue;
            }

            $this->savePaymentPointCustomerId((int) $user['id'], $body);

            if (!empty($body['bankAccounts']) && is_array($body['bankAccounts'])) {
                $mapped = $this->mapPaymentPointAccounts($body['bankAccounts']);
                $allAccounts = $this->mergeUniqueBankAccounts($allAccounts, $mapped);
            }

            if (count($allAccounts) >= 2) {
                break;
            }
        }

        if ($allAccounts !== []) {
            $primary = $allAccounts[0];
            if (!$this->saveVirtualAccount((int) $user['id'], [
                'bank_name' => $primary['bank_name'],
                'account_number' => $primary['account_number'],
                'account_name' => $primary['account_name'],
                'provider' => 'paymentpoint',
            ], $allAccounts)) {
                error_log('PaymentPoint VA created but database save failed for user ' . (int) $user['id']);
                return [
                    'success' => false,
                    'message' => 'Funding account was created but could not be saved. Run the KYC database migration, then try again.',
                ];
            }

            return [
                'success' => true,
                'bank_name' => $primary['bank_name'],
                'account_number' => $primary['account_number'],
                'account_name' => $primary['account_name'],
                'provider' => 'paymentpoint',
                'all_accounts' => $allAccounts,
            ];
        }

        $errorMsg = $this->extractPaymentPointError($lastBody, $lastRaw);
        if (is_array($lastBody) && ($lastBody['status'] ?? '') === 'success' && empty($lastBody['bankAccounts'])) {
            $errorMsg .= ' Ask PaymentPoint support to enable PalmPay (20946) and Opay (20897) reserved accounts for business ID: ' . $businessId . '.';
        }

        error_log('PaymentPoint VA failed (HTTP ' . $lastHttpCode . '): ' . ($lastRaw !== '' ? $lastRaw : $errorMsg));

        return ['success' => false, 'code' => 'va_failed', 'message' => $errorMsg];
    }

    private function validatePaymentPointBusinessId($businessId, $apiKey, $secretKey) {
        // PaymentPoint Business IDs vary in format (short codes and long hex
        // strings are both valid per their docs), so we only guard against the
        // one mistake we can be sure of: pasting the API key or Bearer secret
        // into the Business ID field. PaymentPoint itself validates the value.
        if (strcasecmp($businessId, $apiKey) === 0) {
            return 'PaymentPoint Business ID must not be the API key. In admin, Business ID goes in the Business ID field; API key goes in the API Key field.';
        }
        if (strcasecmp($businessId, $secretKey) === 0) {
            return 'PaymentPoint Business ID must not be the Bearer secret. Copy the Business ID from your PaymentPoint dashboard.';
        }
        return null;
    }

    private function savePaymentPointCustomerId($userId, array $body) {
        $customerId = trim((string) ($body['customer']['customer_id'] ?? ''));
        if ($customerId === '' || !users_has_column($this->pdo, 'paymentpoint_customer_id')) {
            return;
        }

        try {
            $stmt = $this->pdo->prepare(
                'UPDATE users SET paymentpoint_customer_id = ? WHERE id = ? AND (paymentpoint_customer_id IS NULL OR paymentpoint_customer_id = \'\')'
            );
            $stmt->execute([$customerId, (int) $userId]);
        } catch (PDOException $e) {
            error_log('savePaymentPointCustomerId failed: ' . $e->getMessage());
        }
    }

    private function isPaymentPointHttpSuccess(array $result) {
        $code = (int) ($result['http_code'] ?? 0);
        return $code >= 200 && $code < 300;
    }

    private function isPaymentPointBodySuccess($body) {
        return is_array($body) && (($body['status'] ?? '') === 'success');
    }

    /**
     * @param list<array{bank_name: string, account_number: string, account_name: string}> $existing
     * @param list<array{bank_name: string, account_number: string, account_name: string}> $incoming
     * @return list<array{bank_name: string, account_number: string, account_name: string}>
     */
    private function mergeUniqueBankAccounts(array $existing, array $incoming) {
        $seen = [];
        foreach ($existing as $acc) {
            $seen[$acc['account_number']] = true;
        }

        foreach ($incoming as $acc) {
            if (!isset($seen[$acc['account_number']])) {
                $existing[] = $acc;
                $seen[$acc['account_number']] = true;
            }
        }

        return $existing;
    }

    private function buildAccountResponse(array $user) {
        $allAccounts = $this->decodeStoredAccounts($user);

        return [
            'success' => true,
            'bank_name' => (string) ($user['virtual_bank_name'] ?? ($allAccounts[0]['bank_name'] ?? '')),
            'account_number' => (string) $user['virtual_account_number'],
            'account_name' => (string) ($user['virtual_account_name'] ?? ($allAccounts[0]['account_name'] ?? '')),
            'provider' => (string) ($user['virtual_account_provider'] ?? ''),
            'all_accounts' => $allAccounts,
        ];
    }

    private function decodeStoredAccounts(array $user) {
        if (!empty($user['virtual_accounts_json'])) {
            $decoded = json_decode((string) $user['virtual_accounts_json'], true);
            if (is_array($decoded) && $decoded !== []) {
                return $decoded;
            }
        }

        if (empty($user['virtual_account_number'])) {
            return [];
        }

        return [[
            'bank_name' => (string) ($user['virtual_bank_name'] ?? ''),
            'account_number' => (string) $user['virtual_account_number'],
            'account_name' => (string) ($user['virtual_account_name'] ?? ''),
        ]];
    }

    private function mapPaymentPointAccounts(array $accounts) {
        $bankNames = ['20946' => 'PalmPay', '20897' => 'Opay'];
        $mapped = [];

        foreach ($accounts as $acc) {
            if (!is_array($acc)) {
                continue;
            }
            $number = (string) ($acc['accountNumber'] ?? '');
            if ($number === '') {
                continue;
            }
            $bankCode = (string) ($acc['bankCode'] ?? '');
            $mapped[] = [
                'bank_name' => (string) ($acc['bankName'] ?? ($bankNames[$bankCode] ?? 'Bank')),
                'account_number' => $number,
                'account_name' => (string) ($acc['accountName'] ?? ''),
            ];
        }

        return $mapped;
    }

    private function mapProviderAccounts(array $accounts, $bankKey, $numberKey, $nameKey) {
        $mapped = [];
        foreach ($accounts as $acc) {
            if (!is_array($acc)) {
                continue;
            }
            $number = (string) ($acc[$numberKey] ?? '');
            if ($number === '') {
                continue;
            }
            $mapped[] = [
                'bank_name' => (string) ($acc[$bankKey] ?? 'Bank'),
                'account_number' => $number,
                'account_name' => (string) ($acc[$nameKey] ?? ''),
            ];
        }
        return $mapped;
    }

    private function extractPaymentPointError($body, $raw) {
        if (!is_array($body)) {
            return 'Failed to create PaymentPoint account.';
        }

        $message = (string) ($body['message'] ?? 'Failed to create PaymentPoint account.');

        if (!empty($body['errors']) && is_array($body['errors'])) {
            $errors = array_filter(array_map('strval', $body['errors']));
            if ($errors !== []) {
                if (($body['status'] ?? '') === 'success' && empty($body['bankAccounts'])) {
                    $message = 'PaymentPoint registered the customer but could not issue a bank account.';
                }
                $message .= ' ' . implode(' ', $errors);
            }
        }

        return $message !== '' ? $message : ($raw !== '' ? $raw : 'Failed to create PaymentPoint account.');
    }

    private function getMonnifyToken($config) {
        $baseUrl = rtrim((string) ($config['base_url'] ?? 'https://api.monnify.com'), '/');
        $auth = base64_encode((string) ($config['api_key'] ?? '') . ':' . (string) ($config['secret_key'] ?? ''));

        $ch = curl_init($baseUrl . '/api/v1/auth/login');
        curl_setopt_array($ch, [
            CURLOPT_POST => true,
            CURLOPT_HTTPHEADER => ['Authorization: Basic ' . $auth],
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => 30,
        ]);
        $response = curl_exec($ch);
        curl_close($ch);

        $result = json_decode((string) $response, true);
        if (!empty($result['requestSuccessful']) && !empty($result['responseBody']['accessToken'])) {
            return (string) $result['responseBody']['accessToken'];
        }

        error_log('Monnify auth failed: ' . $response);
        return false;
    }

    private function saveVirtualAccount($userId, array $data, $allAccounts = null, $accountReference = null) {
        $json = null;
        if (is_array($allAccounts) && $allAccounts !== []) {
            $json = json_encode($allAccounts);
        }

        $hasJson     = users_has_column($this->pdo, 'virtual_accounts_json');
        $hasMonnify  = users_has_column($this->pdo, 'monnify_account_reference');

        if ($hasJson && $hasMonnify) {
            $extendedSql = 'UPDATE users SET virtual_bank_name = ?, virtual_account_number = ?,
                 virtual_account_name = ?, virtual_account_provider = ?,
                 virtual_accounts_json = ?, monnify_account_reference = COALESCE(?, monnify_account_reference)
                 WHERE id = ?';
            try {
                $stmt = $this->pdo->prepare($extendedSql);
                $stmt->execute([
                    $data['bank_name'],
                    $data['account_number'],
                    $data['account_name'],
                    $data['provider'],
                    $json,
                    $accountReference,
                    (int) $userId,
                ]);
                return true;
            } catch (PDOException $e) {
                error_log('saveVirtualAccount extended update failed: ' . $e->getMessage());
            }
        }

        $legacySql = 'UPDATE users SET virtual_bank_name = ?, virtual_account_number = ?,
             virtual_account_name = ?, virtual_account_provider = ?
             WHERE id = ?';

        try {
            $stmt = $this->pdo->prepare($legacySql);
            $stmt->execute([
                $data['bank_name'],
                $data['account_number'],
                $data['account_name'],
                $data['provider'],
                (int) $userId,
            ]);
            return true;
        } catch (PDOException $e) {
            error_log('saveVirtualAccount legacy update failed: ' . $e->getMessage());
            return false;
        }
    }

    private function curlJsonPost($url, array $payload, array $headers) {
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => json_encode($payload),
            CURLOPT_HTTPHEADER => $headers,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => 30,
            CURLOPT_SSL_VERIFYPEER => true,
        ]);
        $raw = (string) curl_exec($ch);
        $httpCode = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        $body = json_decode($raw, true);

        return [
            'http_code' => $httpCode,
            'body' => is_array($body) ? $body : null,
            'raw' => $raw,
        ];
    }
}
