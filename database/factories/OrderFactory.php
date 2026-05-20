<?php

declare(strict_types=1);

namespace Database\Factories;

use Domain\Ordering\Enums\OrderStatus;
use Domain\Ordering\Models\Entities\Order;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\DB;

/**
 * @extends Factory<Order>
 */
class OrderFactory extends Factory
{
    protected $model = Order::class;

    /**
     * Riyadh center: 24.7136 N, 46.6753 E.
     * Spread orders within ~10 km radius for realistic dispatching.
     */
    private const RIYADH_LAT = 24.7136;
    private const RIYADH_LNG = 46.6753;
    private const SPREAD_DEG = 0.08;

    public function definition(): array
    {
        $pickup = $this->randomPoint();
        $dropoff = $this->randomPoint();

        return [
            'customer_name' => $this->faker->name(),
            'customer_phone' => $this->faker->e164PhoneNumber(),
            'status' => OrderStatus::Pending->value,
            'driver_id' => null,
            'assigned_at' => null,
            'picked_up_at' => null,
            'delivered_at' => null,
            'pickup_point' => $this->pointWkt($pickup['lat'], $pickup['lng']),
            'dropoff_point' => $this->pointWkt($dropoff['lat'], $dropoff['lng']),
        ];
    }

    public function pending(): self
    {
        return $this->state(fn () => ['status' => OrderStatus::Pending->value]);
    }

    private function randomPoint(): array
    {
        return [
            'lat' => self::RIYADH_LAT + $this->faker->randomFloat(6, -self::SPREAD_DEG, self::SPREAD_DEG),
            'lng' => self::RIYADH_LNG + $this->faker->randomFloat(6, -self::SPREAD_DEG, self::SPREAD_DEG),
        ];
    }

    private function pointWkt(float $lat, float $lng): \Illuminate\Database\Query\Expression
    {
        return DB::raw(sprintf(
            "ST_SetSRID(ST_MakePoint(%.6f, %.6f), 4326)::geography",
            $lng,
            $lat,
        ));
    }
}
