<?php

declare(strict_types=1);

namespace Domain\Dispatching\Exceptions;

use RuntimeException;

class NoAvailableDriverException extends RuntimeException
{
    public static function forOrder(int $orderId): self
    {
        return new self("No available driver could be assigned to order #{$orderId}.");
    }
}
