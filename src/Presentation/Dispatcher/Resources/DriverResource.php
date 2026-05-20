<?php

declare(strict_types=1);

namespace Presentation\Dispatcher\Resources;

use Domain\Dispatching\Models\Entities\Driver;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Driver
 */
class DriverResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'phone' => $this->phone,
            'status' => $this->status->value,
            'last_location_update_at' => $this->last_location_update_at?->toAtomString(),
        ];
    }
}
