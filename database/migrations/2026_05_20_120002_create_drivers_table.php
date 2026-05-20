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
        Schema::create('drivers', function (Blueprint $table): void {
            $table->id();
            $table->string('name');
            $table->string('phone')->unique();
            $table->string('status', 16)->default('offline');
            $table->timestamp('last_location_update_at')->nullable();
            $table->timestamps();
        });

        DB::statement("ALTER TABLE drivers ADD COLUMN location geography(Point, 4326)");
        DB::statement('CREATE INDEX drivers_location_gix ON drivers USING GIST (location)');
        DB::statement("CREATE INDEX drivers_available_idx ON drivers (id) WHERE status = 'available'");
    }

    public function down(): void
    {
        Schema::dropIfExists('drivers');
    }
};
