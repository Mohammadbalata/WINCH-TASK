<?php

declare(strict_types=1);

namespace Database\Factories;

use Domain\Dispatching\Enums\DriverStatus;
use Domain\Dispatching\Models\Entities\Driver;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\DB;

/**
 * @extends Factory<Driver>
 */
class DriverFactory extends Factory
{
    protected $model = Driver::class;

    private const RIYADH_LAT = 24.7136;
    private const RIYADH_LNG = 46.6753;
    private const SPREAD_DEG = 0.08;

    public function definition(): array
    {
        $lat = self::RIYADH_LAT + $this->faker->randomFloat(6, -self::SPREAD_DEG, self::SPREAD_DEG);
        $lng = self::RIYADH_LNG + $this->faker->randomFloat(6, -self::SPREAD_DEG, self::SPREAD_DEG);

        return [
            'name' => $this->faker->name(),
            'phone' => $this->faker->unique()->e164PhoneNumber(),
            'status' => DriverStatus::Available->value,
            'last_location_update_at' => now(),
            'location' => DB::raw(sprintf(
                "ST_SetSRID(ST_MakePoint(%.6f, %.6f), 4326)::geography",
                $lng,
                $lat,
            )),
        ];
    }

    public function offline(): self
    {
        return $this->state(fn () => ['status' => DriverStatus::Offline->value]);
    }
}
