<?php

declare(strict_types=1);

namespace Domain\Dispatching\Actions;

use DateTimeImmutable;
use Domain\Dispatching\Contracts\DriverLocator;
use Domain\Dispatching\DataTransferObjects\AssignmentResult;
use Domain\Dispatching\Enums\DriverStatus;
use Domain\Dispatching\Exceptions\NoAvailableDriverException;
use Domain\Ordering\Contracts\OrderRepository;
use Domain\Ordering\Enums\OrderStatus;
use Domain\Ordering\Exceptions\OrderAlreadyAssignedException;
use Domain\Ordering\Exceptions\OrderNotFoundException;
use Illuminate\Support\Facades\DB;

/**
 * The dispatch use case.
 *
 * Wraps the whole assignment in a DB transaction so the three writes
 * (order row, driver row, partial unique index check) are atomic, and
 * relies on row-level locks to make concurrent assigns safe:
 *
 *   1. SELECT ... FOR UPDATE on the order row (via OrderRepository) —
 *      ensures only one assigner sees this order as 'pending'.
 *   2. SELECT ... FOR UPDATE OF d SKIP LOCKED on the nearest available
 *      driver (via PostgisDriverLocator) — ensures two concurrent
 *      assigns pick different drivers, or one fails fast.
 *   3. Update order + driver, commit.
 *
 * The partial unique index `one_active_order_per_driver` is the
 * defense-in-depth: even with a bug, the DB refuses to give a driver
 * a second active order.
 */
final class AssignOrderToDriverAction
{
    public function __construct(
        private readonly OrderRepository $orders,
        private readonly DriverLocator $locator,
    ) {}

    public function execute(int $orderId): AssignmentResult
    {
        return DB::transaction(function () use ($orderId): AssignmentResult {
            $order = $this->orders->lockForAssignment($orderId);

            if ($order === null) {
                throw OrderNotFoundException::forId($orderId);
            }

            if ($order->status !== OrderStatus::Pending) {
                throw OrderAlreadyAssignedException::forOrder(
                    $orderId,
                    $order->status->value,
                );
            }

            // pickup_point is geography(Point, 4326). Pull lng/lat as floats
            // so we can pass them into the locator's parameterized SQL.
            ['lng' => $pickupLng, 'lat' => $pickupLat] = $this->pickupCoords($orderId);

            $driver = $this->locator->findNearestAvailable($pickupLat, $pickupLng);

            if ($driver === null) {
                throw NoAvailableDriverException::forOrder($orderId);
            }

            $this->orders->markAsAssignedTo($orderId, $driver['id']);

            DB::table('drivers')
                ->where('id', $driver['id'])
                ->update([
                    'status' => DriverStatus::Busy->value,
                    'updated_at' => now(),
                ]);

            return new AssignmentResult(
                orderId: $orderId,
                driverId: $driver['id'],
                driverName: $driver['name'],
                distanceMeters: $driver['distance_meters'],
                assignedAt: new DateTimeImmutable(),
            );
        });
    }

    /**
     * Read the pickup coordinates as decimal degrees. ST_X/ST_Y on a
     * geography requires a cast to geometry first.
     *
     * @return array{lng:float, lat:float}
     */
    private function pickupCoords(int $orderId): array
    {
        $row = DB::selectOne(
            'SELECT ST_X(pickup_point::geometry) AS lng, ST_Y(pickup_point::geometry) AS lat
             FROM orders WHERE id = ?',
            [$orderId],
        );

        return ['lng' => (float) $row->lng, 'lat' => (float) $row->lat];
    }
}
