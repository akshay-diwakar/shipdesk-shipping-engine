<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     * Design decision: Store raw JSON payload and response for complete auditability of third-party API interactions.
     */
    public function up(): void
    {
        Schema::create('courier_api_logs', function (Blueprint $table) {
            $table->id();
            $table->string('courier');
            $table->string('endpoint');
            $table->json('request');
            $table->json('response')->nullable();
            $table->unsignedSmallInteger('status_code')->nullable();
            $table->unsignedInteger('duration_ms');
            $table->boolean('success');
            $table->timestamp('created_at')->useCurrent();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('courier_api_logs');
    }
};
