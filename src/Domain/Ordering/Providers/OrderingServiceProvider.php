<?php

declare(strict_types=1);

namespace Domain\Ordering\Providers;

use Domain\Ordering\Contracts\OrderRepository;
use Domain\Ordering\Services\EloquentOrderRepository;
use Illuminate\Support\ServiceProvider;

class OrderingServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(OrderRepository::class, EloquentOrderRepository::class);
    }
}
