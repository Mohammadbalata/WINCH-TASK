<?php

declare(strict_types=1);

namespace Domain\Dispatching\Services;

use Domain\Dispatching\Contracts\DriverLocator;
use Domain\Dispatching\Enums\DriverStatus;
use Domain\Ordering\Enums\OrderStatus;
use Illuminate\Support\Facades\DB;

/**
 * PostGIS-backed driver locator.
 *
 * Two-stage query:
 *
 *  1. Inner subquery (no locks): finds the nearest available driver
 *     who has no active order, using the KNN operator (<->) against
 *     the GiST index on drivers.location.
 *
 *  2. Outer SELECT ... FOR UPDATE SKIP LOCKED: takes a row-level lock
 *     on that single chosen driver row.
 *
 * Why two stages: combining FOR UPDATE with LIMIT + KNN + NOT EXISTS
 * in a single query trips PostgreSQL's "attempted to lock invisible
 * tuple" guard under concurrent updates (the planner can re-evaluate
 * the subquery during locking). Locking only the outer row sidesteps
 * that and keeps the semantics we want.
 *
 * Concurrency: if the chosen driver row is locked by another in-flight
 * assignment, SKIP LOCKED returns nothing and we surface "no available
 * driver" — the caller may retry; on retry, the now-busy driver is
 * filtered out of the candidate set. The partial unique index
 * `one_active_order_per_driver` is the final hard invariant.
 *
 * Must be called inside an open transaction.
 */
final class PostgisDriverLocator implements DriverLocator
{
    public function findNearestAvailable(
        float $pickupLatitude,
        float $pickupLongitude,
    ): ?array {
        $activeStatuses = OrderStatus::activeValues();
        $placeholders = implode(',', array_fill(0, count($activeStatuses), '?'));

        $sql = <<<SQL
            SELECT
                d.id,
                d.name,
                ST_Distance(
                    d.location,
                    ST_SetSRID(ST_MakePoint(?, ?), 4326)::geography
                ) AS distance_meters
            FROM drivers d
            WHERE d.id = (
                SELECT d2.id
                FROM drivers d2
                WHERE d2.status = ?
                  AND d2.location IS NOT NULL
                  AND NOT EXISTS (
                      SELECT 1
                      FROM orders o
                      WHERE o.driver_id = d2.id
                        AND o.status IN ($placeholders)
                  )
                ORDER BY d2.location <-> ST_SetSRID(ST_MakePoint(?, ?), 4326)::geography
                LIMIT 1
            )
            FOR UPDATE SKIP LOCKED
        SQL;

        $bindings = [
            $pickupLongitude, $pickupLatitude, // ST_Distance reported to caller
            DriverStatus::Available->value,
            ...$activeStatuses,
            $pickupLongitude, $pickupLatitude, // KNN order
        ];

        $row = DB::selectOne($sql, $bindings);

        if ($row === null) {
            return null;
        }

        return [
            'id' => (int) $row->id,
            'name' => (string) $row->name,
            'distance_meters' => (float) $row->distance_meters,
        ];
    }
}
