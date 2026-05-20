<?php

declare(strict_types=1);

namespace Domain\Dispatching\Services;

use Domain\Dispatching\Actions\AssignOrderToDriverAction;
use Domain\Dispatching\Contracts\AssignmentService;
use Domain\Dispatching\DataTransferObjects\AssignmentResult;

/**
 * Internal implementation of the AssignmentService contract.
 *
 * A thin wrapper that delegates to AssignOrderToDriverAction. Kept as
 * its own class so the contract has a stable binding target and so the
 * Presentation layer never imports the Action directly.
 */
final class DispatchAssignmentService implements AssignmentService
{
    public function __construct(
        private readonly AssignOrderToDriverAction $action,
    ) {}

    public function assign(int $orderId): AssignmentResult
    {
        return $this->action->execute($orderId);
    }
}
