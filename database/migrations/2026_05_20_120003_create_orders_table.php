<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('orders', function (Blueprint $table): void {
            $table->id();
            $table->string('customer_name');
            $table->string('customer_phone')->nullable();
            $table->string('status', 16)->default('pending');
            $table->foreignId('driver_id')
                ->nullable()
                ->constrained('drivers')
                ->nullOnDelete();
            $table->timestamp('assigned_at')->nullable();
            $table->timestamp('picked_up_at')->nullable();
            $table->timestamp('delivered_at')->nullable();
            $table->timestamps();
        });

        DB::statement("ALTER TABLE orders ADD COLUMN pickup_point geography(Point, 4326) NOT NULL");
        DB::statement("ALTER TABLE orders ADD COLUMN dropoff_point geography(Point, 4326) NOT NULL");
    }

    public function down(): void
    {
        Schema::dropIfExists('orders');
    }
};
