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
 * The query:
 *   - sorts drivers by geodesic distance to the pickup point
 *     (geography <-> geography uses spheroid math + the GiST index)
 *   - filters to status='available' and no currently-active order
 *   - takes a row-level lock with SKIP LOCKED so concurrent assigns
 *     cannot pick the same driver
 *
 * MUST be called inside a transaction. Caller wraps the whole assign
 * use case in DB::transaction(...).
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
            WHERE d.status = ?
              AND d.location IS NOT NULL
              AND NOT EXISTS (
                  SELECT 1
                  FROM orders o
                  WHERE o.driver_id = d.id
                    AND o.status IN ($placeholders)
              )
            ORDER BY d.location <-> ST_SetSRID(ST_MakePoint(?, ?), 4326)::geography
            LIMIT 1
            FOR UPDATE OF d SKIP LOCKED
        SQL;

        $bindings = [
            $pickupLongitude, $pickupLatitude, // ST_Distance point
            DriverStatus::Available->value,
            ...$activeStatuses,
            $pickupLongitude, $pickupLatitude, // ORDER BY point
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
