<?php

use App\Providers\AppServiceProvider;
use Domain\Dispatching\Providers\DispatchingServiceProvider;
use Domain\Ordering\Providers\OrderingServiceProvider;
use Presentation\Dispatcher\Providers\DispatcherRouteServiceProvider;

return [
    AppServiceProvider::class,
    OrderingServiceProvider::class,
    DispatchingServiceProvider::class,
    DispatcherRouteServiceProvider::class,
];
