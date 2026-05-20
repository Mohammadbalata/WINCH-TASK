<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // Active-orders hot path: dispatcher dashboard reads pending/active
        // orders ordered by created_at. A composite index keeps that scan
        // bounded as the orders table grows.
        DB::statement('CREATE INDEX orders_status_created_idx ON orders (status, created_at)');

        // DB-level invariant: a driver can have at most one active order.
        // Application logic enforces this too, but the partial unique index
        // makes it impossible to violate even with a buggy code path.
        DB::statement(
            "CREATE UNIQUE INDEX one_active_order_per_driver "
            ."ON orders (driver_id) "
            ."WHERE status IN ('assigned','picked_up') AND driver_id IS NOT NULL"
        );
    }

    public function down(): void
    {
        DB::statement('DROP INDEX IF EXISTS one_active_order_per_driver');
        DB::statement('DROP INDEX IF EXISTS orders_status_created_idx');
    }
};
