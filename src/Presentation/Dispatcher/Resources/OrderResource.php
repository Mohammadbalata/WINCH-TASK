<?php

declare(strict_types=1);

namespace Presentation\Dispatcher\Resources;

use Domain\Ordering\Models\Entities\Order;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Order
 */
class OrderResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'customer_name' => $this->customer_name,
            'customer_phone' => $this->customer_phone,
            'status' => $this->status->value,
            'driver_id' => $this->driver_id,
            'assigned_at' => $this->assigned_at?->toAtomString(),
            'picked_up_at' => $this->picked_up_at?->toAtomString(),
            'delivered_at' => $this->delivered_at?->toAtomString(),
            'created_at' => $this->created_at->toAtomString(),
        ];
    }
}
