<?php

declare(strict_types=1);

namespace App\Exceptions;

use Exception;

class ApiException extends Exception
{
    public function __construct(
        string $message = 'API request failed.',
        private readonly int $httpCode = 502,
        private readonly ?array $providerResponse = null,
        ?\Throwable $previous = null
    ) {
        parent::__construct($message, $httpCode, $previous);
    }

    public function httpCode(): int
    {
        return $this->httpCode;
    }

    /** @return array<string, mixed>|null */
    public function providerResponse(): ?array
    {
        return $this->providerResponse;
    }
}
