<?php

declare(strict_types=1);

namespace App\Exceptions;

use Exception;

class WalletException extends Exception
{
    public function __construct(
        string $message = 'Wallet operation failed.',
        private readonly int $httpCode = 402,
        ?\Throwable $previous = null
    ) {
        parent::__construct($message, $httpCode, $previous);
    }

    public function httpCode(): int
    {
        return $this->httpCode;
    }
}
