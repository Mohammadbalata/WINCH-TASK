<?php

declare(strict_types=1);

namespace Domain\Ordering\Contracts;

use Domain\Ordering\Enums\OrderStatus;
use Domain\Ordering\Models\Entities\Order;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

/**
 * Public gate of the Ordering domain.
 *
 * Everything outside this domain (other domains, the Presentation layer)
 * MUST go through this contract — never directly through the Order model
 * or any internal service. This is the bounded-context boundary.
 */
interface OrderRepository
{
    /**
     * Fetch an order by id, or null if it does not exist.
     */
    public function find(int $orderId): ?Order;

    /**
     * Pessimistically lock an order row for assignment.
     *
     * Must be called inside an open DB transaction. Other transactions
     * trying to lock the same order will wait until this one commits
     * or rolls back. Returns null if the order does not exist.
     */
    public function lockForAssignment(int $orderId): ?Order;

    /**
     * Mark an order as assigned to a driver.
     *
     * Caller is responsible for transaction + locking.
     */
    public function markAsAssignedTo(int $orderId, int $driverId): void;

    /**
     * List orders belonging to a driver, with optional status filter.
     */
    public function listForDriver(
        int $driverId,
        ?OrderStatus $status,
        int $perPage,
    ): LengthAwarePaginator;

    /**
     * List orders matching a status (defaults to pending) for the
     * dispatcher dashboard.
     */
    public function listByStatus(
        OrderStatus $status,
        int $perPage,
    ): LengthAwarePaginator;
}
