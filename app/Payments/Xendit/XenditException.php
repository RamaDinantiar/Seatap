<?php

namespace App\Payments\Xendit;

use RuntimeException;
use Throwable;

class XenditException extends RuntimeException
{
    public function __construct(string $message, int $status = 0, public readonly ?string $errorCode = null, ?Throwable $previous = null)
    {
        parent::__construct($message, $status, $previous);
    }
}
