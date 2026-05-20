<?php

declare(strict_types=1);

namespace Database\Seeders;

use Domain\Dispatching\Models\Entities\Driver;
use Domain\Ordering\Models\Entities\Order;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        Driver::factory()->count(50)->create();
        Driver::factory()->offline()->count(10)->create();

        Order::factory()->pending()->count(200)->create();
    }
}
