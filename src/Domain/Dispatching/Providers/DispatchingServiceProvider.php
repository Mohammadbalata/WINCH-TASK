<?php

declare(strict_types=1);

namespace Domain\Dispatching\Providers;

use Domain\Dispatching\Contracts\AssignmentService;
use Domain\Dispatching\Contracts\DriverLocator;
use Domain\Dispatching\Services\DispatchAssignmentService;
use Domain\Dispatching\Services\PostgisDriverLocator;
use Illuminate\Support\ServiceProvider;

class DispatchingServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(DriverLocator::class, PostgisDriverLocator::class);
        $this->app->bind(AssignmentService::class, DispatchAssignmentService::class);
    }
}
