<?php

declare(strict_types=1);

namespace Domain\Dispatching\Contracts;

/**
 * Finds the nearest available driver to a given pickup point.
 *
 * Implementations MUST:
 *   - only consider drivers whose status is 'available'
 *   - exclude drivers who currently hold an active order
 *   - take a row-level lock with SKIP LOCKED so two concurrent
 *     assignments cannot pick the same driver
 *
 * Returns null when no candidate driver exists.
 *
 * Must be called inside an open DB transaction.
 */
interface DriverLocator
{
    /**
     * @return array{id:int, name:string, distance_meters:float}|null
     */
    public function findNearestAvailable(
        float $pickupLatitude,
        float $pickupLongitude,
    ): ?array;
}
