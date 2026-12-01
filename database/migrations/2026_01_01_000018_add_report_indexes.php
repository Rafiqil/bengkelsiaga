<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('payments', function (Blueprint $t) {
            $t->index(['status', 'paid_at'], 'payments_status_paid_at_index');
        });

        Schema::table('orders', function (Blueprint $t) {
            $t->index(['status', 'paid_at'], 'orders_status_paid_at_index');
            $t->index('completed_at', 'orders_completed_at_index');
            $t->index('cancelled_at', 'orders_cancelled_at_index');
        });

        Schema::table('mechanic_locations', function (Blueprint $t) {
            $t->index('recorded_at', 'mechanic_locations_recorded_at_index');
        });
    }

    public function down(): void
    {
        Schema::table('payments', fn (Blueprint $t) => $t->dropIndex('payments_status_paid_at_index'));

        Schema::table('orders', function (Blueprint $t) {
            $t->dropIndex('orders_status_paid_at_index');
            $t->dropIndex('orders_completed_at_index');
            $t->dropIndex('orders_cancelled_at_index');
        });

        Schema::table('mechanic_locations', fn (Blueprint $t) => $t->dropIndex('mechanic_locations_recorded_at_index'));
    }
};