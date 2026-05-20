<?php

declare(strict_types=1);

namespace Domain\Ordering\Models\Scopes;

use Domain\Ordering\Enums\OrderStatus;
use Illuminate\Database\Eloquent\Builder;

trait ActiveOrdersScope
{
    public function scopePending(Builder $query): Builder
    {
        return $query->where('status', OrderStatus::Pending->value);
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->whereIn('status', OrderStatus::activeValues());
    }

    public function scopeStatus(Builder $query, OrderStatus|string $status): Builder
    {
        $value = $status instanceof OrderStatus ? $status->value : $status;

        return $query->where('status', $value);
    }
}
