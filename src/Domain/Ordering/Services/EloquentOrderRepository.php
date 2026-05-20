<?php

declare(strict_types=1);

namespace Domain\Ordering\Services;

use Domain\Ordering\Contracts\OrderRepository;
use Domain\Ordering\Enums\OrderStatus;
use Domain\Ordering\Models\Entities\Order;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;

/**
 * Internal Eloquent implementation of OrderRepository.
 *
 * Bound to the contract in OrderingServiceProvider; not resolved
 * directly by anything outside the Ordering domain.
 */
final class EloquentOrderRepository implements OrderRepository
{
    public function find(int $orderId): ?Order
    {
        return Order::query()->find($orderId);
    }

    public function lockForAssignment(int $orderId): ?Order
    {
        return Order::query()
            ->lockForUpdate()
            ->find($orderId);
    }

    public function markAsAssignedTo(int $orderId, int $driverId): void
    {
        DB::table('orders')
            ->where('id', $orderId)
            ->update([
                'status' => OrderStatus::Assigned->value,
                'driver_id' => $driverId,
                'assigned_at' => now(),
                'updated_at' => now(),
            ]);
    }

    public function listForDriver(
        int $driverId,
        ?OrderStatus $status,
        int $perPage,
    ): LengthAwarePaginator {
        $query = Order::query()
            ->where('driver_id', $driverId)
            ->latest('id');

        if ($status !== null) {
            $query->where('status', $status->value);
        }

        return $query->paginate($perPage);
    }

    public function listByStatus(
        OrderStatus $status,
        int $perPage,
    ): LengthAwarePaginator {
        return Order::query()
            ->where('status', $status->value)
            ->latest('id')
            ->paginate($perPage);
    }
}
