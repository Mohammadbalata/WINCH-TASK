<?php

declare(strict_types=1);

namespace Domain\Dispatching\Models\Entities;

use Database\Factories\DriverFactory;
use Domain\Dispatching\Enums\DriverStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property string $name
 * @property string $phone
 * @property DriverStatus $status
 * @property \Illuminate\Support\Carbon|null $last_location_update_at
 * @property \Illuminate\Support\Carbon $created_at
 * @property \Illuminate\Support\Carbon $updated_at
 */
class Driver extends Model
{
    /** @use HasFactory<DriverFactory> */
    use HasFactory;

    protected $table = 'drivers';

    protected $guarded = [];

    protected $casts = [
        'status' => DriverStatus::class,
        'last_location_update_at' => 'datetime',
    ];

    protected static function newFactory(): DriverFactory
    {
        return DriverFactory::new();
    }
}
