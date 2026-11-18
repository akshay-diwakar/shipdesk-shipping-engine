<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     * Design decision: Composite index on (seller_id, status, created_at) eliminates filesort
     * and performs index range scan across high-volume shipment datasets.
     */
    public function up(): void
    {
        Schema::table('shipments', function (Blueprint $table) {
            $table->index(['seller_id', 'status', 'created_at'], 'shipments_seller_status_created_idx');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('shipments', function (Blueprint $table) {
            $table->dropIndex('shipments_seller_status_created_idx');
        });
    }
};
