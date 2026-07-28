<?php

declare(strict_types=1);

namespace App\Exceptions;

use Exception;

class AuthException extends Exception
{
    public function __construct(
        string $message = 'Authentication failed.',
        private readonly int $httpCode = 401,
        ?\Throwable $previous = null
    ) {
        parent::__construct($message, $httpCode, $previous);
    }

    public function httpCode(): int
    {
        return $this->httpCode;
    }
}
