<?php

declare(strict_types=1);

namespace Domain\Ordering\Models\Entities;

use Database\Factories\OrderFactory;
use Domain\Ordering\Enums\OrderStatus;
use Domain\Ordering\Models\Scopes\ActiveOrdersScope;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property string $customer_name
 * @property string|null $customer_phone
 * @property OrderStatus $status
 * @property int|null $driver_id
 * @property \Illuminate\Support\Carbon|null $assigned_at
 * @property \Illuminate\Support\Carbon|null $picked_up_at
 * @property \Illuminate\Support\Carbon|null $delivered_at
 * @property \Illuminate\Support\Carbon $created_at
 * @property \Illuminate\Support\Carbon $updated_at
 */
class Order extends Model
{
    /** @use HasFactory<OrderFactory> */
    use HasFactory;

    use ActiveOrdersScope;

    protected $table = 'orders';

    protected $guarded = [];

    protected $casts = [
        'status' => OrderStatus::class,
        'assigned_at' => 'datetime',
        'picked_up_at' => 'datetime',
        'delivered_at' => 'datetime',
    ];

    protected static function newFactory(): OrderFactory
    {
        return OrderFactory::new();
    }
}
