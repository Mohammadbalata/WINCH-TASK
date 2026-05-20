<?php

declare(strict_types=1);

namespace Presentation\Dispatcher\Providers;

use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;

/**
 * Wires the Dispatcher panel into the framework:
 *   - registers the panel's api.php route file under /api with the
 *     'api' middleware group
 *   - registers the panel's Blade view namespace
 *
 * Each Presentation panel will have its own provider following this
 * shape so panels stay self-contained.
 */
class DispatcherRouteServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        Route::middleware('api')
            ->prefix('api')
            ->group(__DIR__ . '/../Routes/api.php');

        $this->loadViewsFrom(__DIR__ . '/../Views', 'dispatcher');
    }
}
