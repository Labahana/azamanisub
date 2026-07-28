<?php

declare(strict_types=1);

/**
 * Global PHP error, exception, and shutdown logging.
 * All entries go to storage/logs/php_errors.log with full diagnostic detail.
 */
final class ErrorHandler
{
    private static bool $registered = false;

    /** @var list<string> */
    private static array $sensitiveKeys = [
        'password',
        'password_confirmation',
        'pin',
        'transaction_pin',
        'old_pin',
        'new_pin',
        'api_key',
        'secret',
        'token',
        'authorization',
        '_csrf',
        'csrf',
        'jwt',
        'refresh_token',
    ];

    public static function register(): void
    {
        if (self::$registered) {
            return;
        }
        self::$registered = true;

        error_reporting(E_ALL);
        ini_set('log_errors', '1');
        ini_set('error_log', LOG_PATH . '/php_errors.log');
        ini_set('display_errors', APP_DEBUG ? '1' : '0');
        ini_set('display_startup_errors', APP_DEBUG ? '1' : '0');

        set_error_handler([self::class, 'handleError']);
        set_exception_handler([self::class, 'handleException']);
        register_shutdown_function([self::class, 'handleShutdown']);
    }

    public static function handleError(
        int $severity,
        string $message,
        string $file,
        int $line
    ): bool {
        if (!(error_reporting() & $severity)) {
            return false;
        }

        $lines = [
            self::header('PHP', self::severityLabel($severity)),
            'Severity: ' . self::severityName($severity) . " ({$severity})",
            'Message: ' . $message,
            "Location: {$file}:{$line}",
            self::backtraceSection(debug_backtrace(DEBUG_BACKTRACE_IGNORE_ARGS)),
            self::requestSection(),
        ];

        self::flush($lines);
        return true;
    }

    public static function handleException(Throwable $e): void
    {
        self::logThrowable('EXCEPTION', $e);

        if (headers_sent()) {
            exit(1);
        }

        if (self::wantsJsonResponse()) {
            http_response_code(500);
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode([
                'success' => false,
                'message' => APP_DEBUG ? $e->getMessage() : 'Internal server error.',
                'code'    => 500,
            ], JSON_THROW_ON_ERROR);
            exit(1);
        }

        if (!APP_DEBUG) {
            http_response_code(500);
        }

        exit(1);
    }

    public static function handleShutdown(): void
    {
        $error = error_get_last();
        if ($error === null) {
            return;
        }

        $fatalTypes = [
            E_ERROR,
            E_PARSE,
            E_CORE_ERROR,
            E_COMPILE_ERROR,
            E_USER_ERROR,
        ];

        if (!in_array($error['type'], $fatalTypes, true)) {
            return;
        }

        $lines = [
            self::header('FATAL', self::severityLabel($error['type'])),
            'Severity: ' . self::severityName($error['type']) . " ({$error['type']})",
            'Message: ' . $error['message'],
            "Location: {$error['file']}:{$error['line']}",
            self::requestSection(),
        ];

        self::flush($lines);
    }

    public static function writeApp(string $message, string $level = 'error', ?Throwable $throwable = null): void
    {
        if ($throwable !== null) {
            self::logThrowable('APP', $throwable, strtoupper($level), $message);
            return;
        }

        $lines = [
            self::header('APP', strtoupper($level)),
            'Message: ' . $message,
            self::requestSection(),
        ];

        self::flush($lines);
    }

    private static function logThrowable(
        string $type,
        Throwable $e,
        string $level = 'ERROR',
        ?string $context = null
    ): void {
        $lines = [self::header($type, $level)];

        if ($context !== null && $context !== '') {
            $lines[] = 'Context: ' . $context;
        }

        $lines[] = self::throwableSection($e);
        $lines[] = self::requestSection();

        self::flush($lines);
    }

    private static function throwableSection(Throwable $e): string
    {
        $parts = [];
        $depth = 0;

        while (true) {
            $prefix = $depth === 0 ? '' : "Caused by #{$depth}: ";
            $parts[] = $prefix . 'Exception: ' . $e::class;
            $parts[] = $prefix . 'Message: ' . $e->getMessage();
            $parts[] = $prefix . 'Code: ' . (string) $e->getCode();
            $parts[] = $prefix . "File: {$e->getFile()}:{$e->getLine()}";
            $parts[] = $prefix . "Trace:\n" . $e->getTraceAsString();

            $previous = $e->getPrevious();
            if (!$previous instanceof Throwable) {
                break;
            }

            $e = $previous;
            $depth++;
        }

        return implode("\n", $parts);
    }

  /** @param list<array<string, mixed>> $trace */
    private static function backtraceSection(array $trace): string
    {
        if ($trace === []) {
            return "Backtrace:\n(none)";
        }

        $lines = ["Backtrace:"];
        foreach ($trace as $i => $frame) {
            $file = $frame['file'] ?? '[internal]';
            $line = $frame['line'] ?? 0;
            $class = $frame['class'] ?? '';
            $type  = $frame['type'] ?? '';
            $func  = $frame['function'] ?? 'unknown';
            $call  = $class !== '' ? "{$class}{$type}{$func}()" : "{$func}()";
            $lines[] = "#{$i} {$file}:{$line} {$call}";
        }

        return implode("\n", $lines);
    }

    private static function requestSection(): string
    {
        $lines = ['--- Request ---'];

        if (PHP_SAPI === 'cli') {
            $lines[] = 'SAPI: cli';
            if (isset($_SERVER['argv']) && is_array($_SERVER['argv'])) {
                $lines[] = 'Command: ' . implode(' ', $_SERVER['argv']);
            }
            return implode("\n", $lines);
        }

        $lines[] = 'Method: ' . ($_SERVER['REQUEST_METHOD'] ?? 'UNKNOWN');
        $lines[] = 'URI: ' . ($_SERVER['REQUEST_URI'] ?? '');
        $lines[] = 'IP: ' . ($_SERVER['REMOTE_ADDR'] ?? '');
        $lines[] = 'User-Agent: ' . ($_SERVER['HTTP_USER_AGENT'] ?? '');

        if (!empty($_SERVER['HTTP_REFERER'])) {
            $lines[] = 'Referer: ' . $_SERVER['HTTP_REFERER'];
        }

        $session = self::sessionContext();
        if ($session !== '') {
            $lines[] = $session;
        }

        if (!empty($_GET)) {
            $lines[] = 'GET: ' . self::encodePayload(self::redact($_GET));
        }

        if (!empty($_POST)) {
            $lines[] = 'POST: ' . self::encodePayload(self::redact($_POST));
        }

        $raw = file_get_contents('php://input');
        if (is_string($raw) && $raw !== '' && empty($_POST)) {
            $decoded = json_decode($raw, true);
            if (is_array($decoded)) {
                $lines[] = 'Body: ' . self::encodePayload(self::redact($decoded));
            } else {
                $lines[] = 'Body(raw): ' . substr($raw, 0, 2000);
            }
        }

        return implode("\n", $lines);
    }

    private static function sessionContext(): string
    {
        if (session_status() !== PHP_SESSION_ACTIVE) {
            return '';
        }

        $parts = [];
        if (!empty($_SESSION['admin_id'])) {
            $parts[] = 'admin_id=' . (int) $_SESSION['admin_id'];
        }
        if (!empty($_SESSION['user_id'])) {
            $parts[] = 'user_id=' . (int) $_SESSION['user_id'];
        }

        return $parts === [] ? '' : 'Session: ' . implode(', ', $parts);
    }

    /** @param array<string, mixed> $data */
    private static function redact(array $data): array
    {
        $out = [];
        foreach ($data as $key => $value) {
            $keyLower = strtolower((string) $key);
            $isSensitive = false;
            foreach (self::$sensitiveKeys as $needle) {
                if (str_contains($keyLower, $needle)) {
                    $isSensitive = true;
                    break;
                }
            }

            if ($isSensitive) {
                $out[$key] = '[REDACTED]';
                continue;
            }

            if (is_array($value)) {
                $out[$key] = self::redact($value);
                continue;
            }

            $out[$key] = $value;
        }

        return $out;
    }

    /** @param array<string, mixed> $data */
    private static function encodePayload(array $data): string
    {
        try {
            return json_encode($data, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        } catch (JsonException) {
            return '[unserializable payload]';
        }
    }

    private static function header(string $type, string $level): string
    {
        return sprintf(
            '======== [%s] [%s] [%s] ========',
            date('Y-m-d H:i:s'),
            $level,
            $type
        );
    }

    /** @param list<string> $lines */
    private static function flush(array $lines): void
    {
        $entry = implode("\n", $lines) . "\n\n";
        file_put_contents(LOG_PATH . '/php_errors.log', $entry, FILE_APPEND | LOCK_EX);
    }

    private static function wantsJsonResponse(): bool
    {
        $uri = $_SERVER['REQUEST_URI'] ?? '';
        if (str_contains($uri, '/ajax/') || str_contains($uri, '/api/') || str_contains($uri, '/webhooks/')) {
            return true;
        }

        $accept = $_SERVER['HTTP_ACCEPT'] ?? '';
        if (str_contains($accept, 'application/json')) {
            return true;
        }

        return ($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') === 'XMLHttpRequest';
    }

    private static function severityLabel(int $severity): string
    {
        return match ($severity) {
            E_ERROR, E_USER_ERROR, E_CORE_ERROR, E_COMPILE_ERROR => 'ERROR',
            E_WARNING, E_USER_WARNING, E_CORE_WARNING, E_COMPILE_WARNING => 'WARNING',
            E_NOTICE, E_USER_NOTICE => 'NOTICE',
            E_PARSE => 'PARSE',
            E_DEPRECATED, E_USER_DEPRECATED => 'DEPRECATED',
            default => 'UNKNOWN',
        };
    }

    private static function severityName(int $severity): string
    {
        $map = [
            E_ERROR             => 'E_ERROR',
            E_WARNING           => 'E_WARNING',
            E_PARSE             => 'E_PARSE',
            E_NOTICE            => 'E_NOTICE',
            E_CORE_ERROR        => 'E_CORE_ERROR',
            E_CORE_WARNING      => 'E_CORE_WARNING',
            E_COMPILE_ERROR     => 'E_COMPILE_ERROR',
            E_COMPILE_WARNING   => 'E_COMPILE_WARNING',
            E_USER_ERROR        => 'E_USER_ERROR',
            E_USER_WARNING      => 'E_USER_WARNING',
            E_USER_NOTICE       => 'E_USER_NOTICE',
            E_STRICT            => 'E_STRICT',
            E_RECOVERABLE_ERROR => 'E_RECOVERABLE_ERROR',
            E_DEPRECATED        => 'E_DEPRECATED',
            E_USER_DEPRECATED   => 'E_USER_DEPRECATED',
        ];

        return $map[$severity] ?? 'UNKNOWN';
    }
}
