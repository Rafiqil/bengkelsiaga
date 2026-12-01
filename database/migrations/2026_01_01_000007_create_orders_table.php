<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('orders', function (Blueprint $t) {
            $t->id();
            $t->string('order_number', 30)->unique();
            $t->foreignId('customer_id')->constrained()->restrictOnDelete();
            $t->foreignId('vehicle_id')->constrained()->restrictOnDelete();
            $t->foreignId('mechanic_id')->nullable()->constrained()->nullOnDelete();
            $t->foreignId('service_category_id')->nullable()->constrained()->nullOnDelete();
            $t->text('problem_description');
            $t->text('notes')->nullable();
            $t->decimal('latitude', 10, 7);
            $t->decimal('longitude', 10, 7);
            $t->text('address')->nullable();
            $t->string('status', 30)->default('menunggu_mekanik')->index();
            $t->decimal('labor_cost', 12, 2)->default(0);
            $t->decimal('additional_cost', 12, 2)->default(0);
            $t->string('additional_cost_note')->nullable();
            $t->decimal('parts_total', 12, 2)->default(0);
            $t->decimal('total_amount', 12, 2)->default(0);
            $t->text('mechanic_notes')->nullable();
            $t->string('payment_status', 20)->default('belum_bayar')->index();
            $t->timestamp('accepted_at')->nullable();
            $t->timestamp('arrived_at')->nullable();
            $t->timestamp('started_at')->nullable();
            $t->timestamp('completed_at')->nullable();
            $t->timestamp('paid_at')->nullable();
            $t->timestamp('cancelled_at')->nullable();
            $t->timestamps();

            $t->index('created_at');
            $t->index(['mechanic_id', 'status']);
        });
    }

    public function down(): void { Schema::dropIfExists('orders'); }
};