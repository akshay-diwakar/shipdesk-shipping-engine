<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     * Design decision: Added composite index on (seller_id, status, created_at) to optimize seller dashboard queries
     * and a unique constraint on AWB for tracking integrity.
     */
    public function up(): void
    {
        Schema::create('shipments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('seller_id')->constrained('users')->cascadeOnDelete();
            $table->string('courier');
            $table->string('awb')->unique();
            $table->string('pickup_pincode', 10);
            $table->string('delivery_pincode', 10);
            $table->unsignedInteger('weight_grams');
            $table->string('payment_mode'); // cod or prepaid
            $table->decimal('amount', 10, 2);
            $table->string('status'); // e.g. booked, in_transit, delivered, cancelled
            $table->timestamp('created_at')->useCurrent();

            // Composite index for high-volume seller-filtered reporting
            $table->index(['seller_id', 'status', 'created_at']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('shipments');
    }
};
