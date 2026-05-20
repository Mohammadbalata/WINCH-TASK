<?php

declare(strict_types=1);

namespace Domain\Ordering\Exceptions;

use RuntimeException;

class OrderNotFoundException extends RuntimeException
{
    public static function forId(int $orderId): self
    {
        return new self("Order #{$orderId} not found.");
    }
}
