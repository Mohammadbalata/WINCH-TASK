<?php

declare(strict_types=1);

namespace Domain\Ordering\Exceptions;

use RuntimeException;

class OrderAlreadyAssignedException extends RuntimeException
{
    public static function forOrder(int $orderId, string $currentStatus): self
    {
        return new self(
            "Order #{$orderId} cannot be assigned — current status is '{$currentStatus}'."
        );
    }
}
