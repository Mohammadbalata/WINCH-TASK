<?php

declare(strict_types=1);

namespace Domain\Dispatching\Contracts;

use Domain\Dispatching\DataTransferObjects\AssignmentResult;
use Domain\Dispatching\Exceptions\NoAvailableDriverException;
use Domain\Ordering\Exceptions\OrderAlreadyAssignedException;
use Domain\Ordering\Exceptions\OrderNotFoundException;

/**
 * Public gate of the Dispatching domain.
 *
 * @throws OrderNotFoundException
 * @throws OrderAlreadyAssignedException
 * @throws NoAvailableDriverException
 */
interface AssignmentService
{
    public function assign(int $orderId): AssignmentResult;
}
