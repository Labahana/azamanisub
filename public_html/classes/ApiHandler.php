<?php
/**
 * ApiHandler Class
 *
 * Handles external API requests ensuring standard headers and error handling.
 */

defined('APP_RUNNING') or die('Direct access forbidden');

class ApiHandler {
    
    /**
     * Send a POST request to an external API.
     *
     * @param string $url The API Endpoint URL.
     * @param array $payload The data to send (will be JSON encoded).
     * @param array $headers Optional additional headers.
     * @return array Response including success status and data/message.
     */
    public static function post($url, $payload, $headers = [], $isJson = true) {
        $url = self::normalizeRequestUrl($url);
        $postData = self::encodePostData($payload, $isJson);
        $requestHeaders = self::mergeRequestHeaders($headers, $isJson);

        $currentUrl = $url;
        $response = null;
        $httpCode = 0;
        $error = null;

        for ($redirect = 0; $redirect <= 5; $redirect++) {
            $result = self::executePost($currentUrl, $postData, $requestHeaders);
            $response = $result['response'];
            $httpCode = $result['http_code'];
            $error = $result['error'];

            if ($error) {
                return ['success' => false, 'message' => "Connection Error: $error"];
            }

            if (in_array($httpCode, [301, 302, 303, 307, 308], true) && !empty($result['redirect_url'])) {
                $currentUrl = self::normalizeRequestUrl($result['redirect_url']);
                continue;
            }

            break;
        }

        $decodedResponse = json_decode($response, true);

        // Check for HTTP errors
        if ($httpCode >= 400) {
            $msg = $decodedResponse['message'] ?? $decodedResponse['error'] ?? 'External API Error';
            return ['success' => false, 'message' => $msg, 'http_code' => $httpCode, 'raw' => $response];
        }

        return ['success' => true, 'data' => $decodedResponse, 'raw' => $response, 'http_code' => $httpCode];
    }

    /**
     * Build Authorization and optional extra headers for upstream VTU providers.
     */
    public static function buildProviderHeaders(array $apiConfig): array {
        $apiKey = self::normalizeApiKey($apiConfig['api_key'] ?? '');
        $headers = [];

        if ($apiKey !== '') {
            $scheme = strtolower(trim((string) ($apiConfig['auth_scheme'] ?? 'token')));
            if ($scheme === 'bearer') {
                $headers[] = 'Authorization: Bearer ' . $apiKey;
            } else {
                $headers[] = 'Authorization: Token ' . $apiKey;
            }
        }

        $extra = $apiConfig['extra_headers'] ?? null;
        if (is_string($extra) && $extra !== '') {
            $extra = json_decode($extra, true);
        }
        if (is_array($extra)) {
            foreach ($extra as $key => $value) {
                if (is_int($key)) {
                    $headers[] = (string) $value;
                } elseif ($value !== null && $value !== '') {
                    $headers[] = $key . ': ' . $value;
                }
            }
        }

        return $headers;
    }

    /**
     * Clean API key from admin input (strip Token/Bearer prefix, quotes, whitespace).
     */
    public static function normalizeApiKey(?string $apiKey): string {
        $apiKey = trim((string) $apiKey);
        if ($apiKey === '') {
            return '';
        }

        if (preg_match('/^(?:Token|Bearer)\s+(.+)$/i', $apiKey, $matches)) {
            $apiKey = trim($matches[1]);
        }

        return trim($apiKey, " \t\n\r\0\x0B\"'");
    }

    private static function encodePostData(array $payload, bool $isJson): string {
        if ($isJson) {
            return json_encode($payload);
        }

        return http_build_query($payload);
    }

    private static function mergeRequestHeaders(array $headers, bool $isJson): array {
        $defaultHeaders = $isJson
            ? ['Content-Type: application/json', 'Accept: application/json']
            : ['Content-Type: application/x-www-form-urlencoded'];

        return array_merge($defaultHeaders, $headers);
    }

    /**
     * Execute one POST without auto-follow so Authorization survives redirects.
     */
    private static function executePost(string $url, string $postData, array $requestHeaders): array {
        $ch = curl_init($url);

        curl_setopt($ch, CURLOPT_POSTFIELDS, $postData);
        curl_setopt($ch, CURLOPT_HTTPHEADER, $requestHeaders);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_CUSTOMREQUEST, 'POST');
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
        curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, false);
        curl_setopt($ch, CURLOPT_HTTP_VERSION, CURL_HTTP_VERSION_1_1);
        curl_setopt($ch, CURLOPT_TIMEOUT, 20);
        curl_setopt($ch, CURLOPT_FOLLOWLOCATION, false);
        curl_setopt($ch, CURLOPT_HEADER, true);
        curl_setopt($ch, CURLOPT_USERAGENT, 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/91.0.4472.124 Safari/537.36');
        curl_setopt($ch, CURLOPT_IPRESOLVE, CURL_IPRESOLVE_V4);
        curl_setopt($ch, CURLOPT_TCP_KEEPALIVE, 1);

        $rawResponse = curl_exec($ch);
        $httpCode = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $error = curl_error($ch);
        $headerSize = (int) curl_getinfo($ch, CURLINFO_HEADER_SIZE);
        $redirectUrl = curl_getinfo($ch, CURLINFO_REDIRECT_URL) ?: null;

        $response = '';
        $headerBlock = '';
        if (is_string($rawResponse)) {
            $headerBlock = substr($rawResponse, 0, $headerSize);
            $response = substr($rawResponse, $headerSize);
        }

        if (!$redirectUrl && in_array($httpCode, [301, 302, 303, 307, 308], true)) {
            $redirectUrl = self::extractLocationHeader($headerBlock);
            if ($redirectUrl) {
                $redirectUrl = self::resolveRedirectUrl($url, $redirectUrl);
            }
        }

        curl_close($ch);

        return [
            'response' => $response,
            'http_code' => $httpCode,
            'error' => $error ?: null,
            'redirect_url' => $redirectUrl,
        ];
    }

    private static function extractLocationHeader(string $rawResponse): ?string {
        if (!preg_match('/^Location:\s*(.+)$/mi', $rawResponse, $matches)) {
            return null;
        }

        return trim($matches[1]);
    }

    private static function resolveRedirectUrl(string $baseUrl, string $location): string {
        $location = trim($location);
        if ($location === '') {
            return $baseUrl;
        }

        if (preg_match('#^https?://#i', $location)) {
            return $location;
        }

        $parts = parse_url($baseUrl);
        if ($parts === false || empty($parts['scheme']) || empty($parts['host'])) {
            return $location;
        }

        $origin = $parts['scheme'] . '://' . $parts['host'];
        if (!empty($parts['port'])) {
            $origin .= ':' . $parts['port'];
        }

        if ($location[0] === '/') {
            return $origin . $location;
        }

        $basePath = $parts['path'] ?? '/';
        $dir = rtrim(str_replace('\\', '/', dirname($basePath)), '/');
        if ($dir === '.') {
            $dir = '';
        }

        return $origin . ($dir !== '' ? $dir . '/' : '/') . $location;
    }

    /**
     * Evaluate provider JSON for purchase fulfillment (business success vs HTTP 200).
     * Prevents marking success when body says failed/refunded/error.
     *
     * @param array $httpResult Result from post()
     * @return array{ok: bool, message: string, api_ref: ?string, provider_status: ?string, data: ?array, raw: ?string}
     */
    public static function evaluatePurchaseResponse(array $httpResult): array {
        $raw = $httpResult['raw'] ?? null;
        $data = $httpResult['data'] ?? null;

        if (empty($httpResult['success'])) {
            return [
                'ok' => false,
                'message' => $httpResult['message'] ?? 'Provider request failed',
                'api_ref' => null,
                'provider_status' => null,
                'envelope_status' => null,
                'transaction_status' => null,
                'data' => is_array($data) ? $data : null,
                'raw' => $raw,
            ];
        }

        if (!is_array($data) || $data === []) {
            return [
                'ok' => false,
                'message' => 'Empty or invalid provider response',
                'api_ref' => null,
                'provider_status' => null,
                'envelope_status' => null,
                'transaction_status' => null,
                'data' => null,
                'raw' => $raw,
            ];
        }

        $resolved = self::resolvePurchaseOutcome($data);
        $resolved['api_ref'] = self::extractProviderReference($data);
        $resolved['data'] = $data;
        $resolved['raw'] = $raw;

        return $resolved;
    }

    /**
     * Decide if a purchase succeeded using transaction-level status first (data.status),
     * not only the API envelope (top-level status: success).
     */
    private static function resolvePurchaseOutcome(array $data): array {
        $failStatuses = [
            'failed', 'fail', 'failure', 'error', 'refunded', 'refund', 'reversed',
            'reverse', 'cancelled', 'canceled', 'rejected', 'declined', 'invalid',
            'unsuccessful', 'denied',
        ];
        $successStatuses = ['successful', 'success', 'completed', 'delivered', 'active', 'done'];
        $pendingStatuses = ['pending', 'processing', 'queued', 'in progress', 'in-progress'];

        $envelopeStatus = self::extractStatusAtLevel($data);
        $transactionStatus = self::extractNestedTransactionStatus($data);

        // Prefer nested transaction status over envelope (fixes false positives on Alpha/Kirani/etc.)
        $providerStatus = $transactionStatus ?? $envelopeStatus;

        if ($transactionStatus !== null && $envelopeStatus !== null) {
            $txnNorm = self::normalizeStatusToken($transactionStatus);
            $envNorm = self::normalizeStatusToken($envelopeStatus);
            if (in_array($txnNorm, $failStatuses, true) || in_array($txnNorm, $pendingStatuses, true)) {
                $providerStatus = $transactionStatus;
            } elseif (in_array($envNorm, $failStatuses, true) || in_array($envNorm, $pendingStatuses, true)) {
                $providerStatus = $envelopeStatus;
            }
        }

        $statusNorm = $providerStatus !== null ? self::normalizeStatusToken($providerStatus) : '';

        $base = [
            'api_ref' => null,
            'envelope_status' => $envelopeStatus,
            'transaction_status' => $transactionStatus,
            'provider_status' => $providerStatus,
            'data' => $data,
            'raw' => null,
        ];

        if (self::hasErrorCode($data)) {
            return array_merge($base, [
                'ok' => false,
                'message' => self::extractProviderErrorMessage($data, $providerStatus),
            ]);
        }

        if ($statusNorm !== '' && in_array($statusNorm, $failStatuses, true)) {
            return array_merge($base, [
                'ok' => false,
                'message' => self::extractProviderErrorMessage($data, $providerStatus),
            ]);
        }

        if ($statusNorm !== '' && in_array($statusNorm, $pendingStatuses, true)) {
            return array_merge($base, [
                'ok' => false,
                'message' => 'Provider returned pending — purchase not confirmed. Wallet refunded.',
            ]);
        }

        if ($statusNorm !== '' && in_array($statusNorm, $successStatuses, true)) {
            if (self::messageIndicatesFailure(self::collectResponseMessages($data))) {
                return array_merge($base, [
                    'ok' => false,
                    'message' => self::extractProviderErrorMessage($data, $providerStatus),
                ]);
            }
            return array_merge($base, [
                'ok' => true,
                'message' => 'Provider confirmed success',
            ]);
        }

        if (self::hasProviderErrorFields($data)) {
            return array_merge($base, [
                'ok' => false,
                'message' => self::extractProviderErrorMessage($data, $providerStatus),
            ]);
        }

        if (self::messageIndicatesFailure(self::collectResponseMessages($data))) {
            return array_merge($base, [
                'ok' => false,
                'message' => self::extractProviderErrorMessage($data, $providerStatus),
            ]);
        }

        // Boolean success only when nested status does not contradict
        if (array_key_exists('success', $data)) {
            $flag = filter_var($data['success'], FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE);
            if ($flag === false) {
                return array_merge($base, [
                    'ok' => false,
                    'message' => self::extractProviderErrorMessage($data, $providerStatus),
                ]);
            }
            if ($flag === true && $transactionStatus === null && !self::messageIndicatesFailure(self::collectResponseMessages($data))) {
                return array_merge($base, [
                    'ok' => true,
                    'message' => 'Provider confirmed success',
                ]);
            }
            if ($flag === true && $transactionStatus !== null) {
                $txnNorm = self::normalizeStatusToken($transactionStatus);
                if (in_array($txnNorm, $successStatuses, true) && !self::messageIndicatesFailure(self::collectResponseMessages($data))) {
                    return array_merge($base, [
                        'ok' => true,
                        'message' => 'Provider confirmed success',
                    ]);
                }
            }
        }

        if (isset($data['status']) && is_bool($data['status'])) {
            if ($data['status'] === true && $transactionStatus === null) {
                return array_merge($base, [
                    'ok' => true,
                    'message' => 'Provider confirmed success',
                ]);
            }
            return array_merge($base, [
                'ok' => false,
                'message' => self::extractProviderErrorMessage($data, $providerStatus),
            ]);
        }

        return array_merge($base, [
            'ok' => false,
            'message' => 'Could not confirm success from provider (missing or unknown status in response)',
        ]);
    }

    private static function normalizeStatusToken(string $status): string {
        return strtolower(trim($status));
    }

    private static function extractStatusAtLevel(array $level): ?string {
        foreach (['Status', 'status', 'transaction_status', 'trx_status', 'order_status', 'state'] as $key) {
            if (!isset($level[$key]) || $level[$key] === '' || $level[$key] === null || is_array($level[$key])) {
                continue;
            }
            return (string) $level[$key];
        }
        return null;
    }

    /**
     * Transaction result inside data / result / transaction wrappers (checked before envelope).
     */
    private static function extractNestedTransactionStatus(array $data): ?string {
        if (!isset($data['data']) || !is_array($data['data'])) {
            return null;
        }

        $inner = $data['data'];
        $status = self::extractStatusAtLevel($inner);
        if ($status !== null) {
            return $status;
        }

        foreach (['transaction', 'result', 'purchase', 'order', 'payload'] as $wrap) {
            if (isset($inner[$wrap]) && is_array($inner[$wrap])) {
                $status = self::extractStatusAtLevel($inner[$wrap]);
                if ($status !== null) {
                    return $status;
                }
            }
        }

        return null;
    }

    private static function collectResponseMessages(array $data): string {
        $parts = [];
        foreach (['message', 'msg', 'error', 'error_message', 'description'] as $key) {
            if (!empty($data[$key]) && is_string($data[$key])) {
                $parts[] = $data[$key];
            }
        }
        if (isset($data['data']) && is_array($data['data'])) {
            $parts[] = self::collectResponseMessages($data['data']);
        }
        return implode(' ', $parts);
    }

    private static function messageIndicatesFailure(string $message): bool {
        if ($message === '') {
            return false;
        }
        return (bool) preg_match(
            '/\b(fail|failed|failure|unsuccessful|declined|rejected|invalid|denied|unable to|could not|error)\b/i',
            $message
        );
    }

    private static function hasErrorCode(array $data): bool {
        $codes = [];
        if (!empty($data['code'])) {
            $codes[] = strtolower((string) $data['code']);
        }
        if (isset($data['data']['code'])) {
            $codes[] = strtolower((string) $data['data']['code']);
        }
        foreach ($codes as $code) {
            if ($code === '' || $code === 'success' || $code === 'ok' || $code === '200') {
                continue;
            }
            if (str_contains($code, 'fail') || str_contains($code, 'error') || str_contains($code, 'invalid')) {
                return true;
            }
        }
        $envelope = self::normalizeStatusToken((string) ($data['status'] ?? ''));
        if ($envelope === 'error') {
            return true;
        }
        return false;
    }

    private static function extractProviderStatus(array $data): ?string {
        $transaction = self::extractNestedTransactionStatus($data);
        if ($transaction !== null) {
            return $transaction;
        }
        return self::extractStatusAtLevel($data);
    }

    private static function extractProviderReference(array $data): ?string {
        foreach (['transaction_reference', 'id', 'ref', 'reference', 'transaction_id', 'request_id'] as $key) {
            if (!empty($data[$key])) {
                return (string) $data[$key];
            }
        }
        if (isset($data['data']) && is_array($data['data'])) {
            return self::extractProviderReference($data['data']);
        }
        return null;
    }

    private static function extractProviderErrorMessage(array $data, ?string $providerStatus): string {
        foreach (['error_msg', 'error_message', 'message', 'msg', 'error', 'description'] as $key) {
            if (!empty($data[$key]) && is_string($data[$key])) {
                return $data[$key];
            }
        }
        if (isset($data['data']) && is_array($data['data'])) {
            return self::extractProviderErrorMessage($data['data'], $providerStatus);
        }
        if ($providerStatus) {
            return "Provider status: {$providerStatus}";
        }
        return 'Provider reported transaction failure';
    }

    private static function hasProviderErrorFields(array $data): bool {
        if (!empty($data['error_msg']) || !empty($data['error']) || !empty($data['error_message'])) {
            return true;
        }
        if (isset($data['data']) && is_array($data['data'])) {
            return self::hasProviderErrorFields($data['data']);
        }
        return false;
    }

    /**
     * Quick availability check for a provider API.
     * Sends a lightweight GET request to the base URL with a short timeout.
     * Returns true if the server responds (even with 404/405), false if unreachable.
     *
     * @param string $url The API base URL to check.
     * @param array $headers Optional auth headers to include.
     * @param int $timeout Max seconds to wait (default 5).
     * @return bool True if provider is reachable, false otherwise.
     */
    public static function isAvailable($url, $headers = [], $timeout = 5) {
        $ch = curl_init($url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
        curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, false);
        curl_setopt($ch, CURLOPT_TIMEOUT, $timeout);
        curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 3);
        curl_setopt($ch, CURLOPT_NOBODY, true); // HEAD request — no body, fast
        curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
        curl_setopt($ch, CURLOPT_IPRESOLVE, CURL_IPRESOLVE_V4);

        curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $error = curl_error($ch);
        curl_close($ch);

        // If we got ANY HTTP response (even 404, 405, 500), the server is up.
        // Only connection errors / timeouts mean the server is down.
        if ($error) {
            return false; // Connection error, timeout, DNS failure
        }

        // Got an HTTP response — server is reachable.
        // Even 404/405 means the server is alive but the endpoint is different.
        return ($httpCode > 0);
    }

    /**
     * Normalize outbound API URLs (avoid trailing-slash redirects that drop POST body).
     */
    private static function normalizeRequestUrl(string $url): string {
        $url = trim($url);
        if ($url === '') {
            return $url;
        }

        $parts = parse_url($url);
        if ($parts === false || empty($parts['scheme']) || empty($parts['host'])) {
            return rtrim($url, '/');
        }

        $path = $parts['path'] ?? '';
        $preserveTrailingSlash = $path !== '' && str_ends_with($path, '/');
        $path = rtrim($path, '/');
        if ($path === '') {
            $path = '';
        } elseif ($preserveTrailingSlash) {
            $path .= '/';
        }

        $normalized = $parts['scheme'] . '://' . $parts['host'];
        if (!empty($parts['port'])) {
            $normalized .= ':' . $parts['port'];
        }
        $normalized .= $path;
        if (!empty($parts['query'])) {
            $normalized .= '?' . $parts['query'];
        }

        return $normalized;
    }
}
