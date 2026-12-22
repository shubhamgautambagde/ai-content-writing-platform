<?php
declare(strict_types=1);

namespace App\Services\Provider;

use RuntimeException;
use Throwable;

class ProviderException extends RuntimeException
{
    public const DISABLED = 'provider_disabled';
    public const UNAUTHORIZED = 'provider_unauthorized';
    public const RATE_LIMITED = 'provider_rate_limited';
    public const UPSTREAM = 'provider_upstream_error';
    public const NETWORK = 'provider_network_error';

    public string $errorCode;

    public function __construct(string $message, string $code = '', ?Throwable $previous = null)
    {
        parent::__construct($message, 0, $previous);
        $this->errorCode = $code;
    }

    public function errorCode(): string
    {
        return $this->errorCode;
    }
}
