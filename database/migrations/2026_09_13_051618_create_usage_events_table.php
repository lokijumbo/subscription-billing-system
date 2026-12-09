<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('usage_events', function (Blueprint $table) {
            $table->id();
            // $table->foreignId('customer_id')->constrained();
            // $table->foreignId('merchant_id')->constrained(); // denormalized for fast dashboard queries


            $table->unsignedBigInteger('merchant_id');
            $table->foreign('merchant_id')->references('id')->on('merchants')->onDelete('cascade');
            $table->unsignedBigInteger('customer_id');
            $table->foreign('customer_id')->references('id')->on('customers')->onDelete('cascade');

            $table->string('idempotency_key')->unique(); // prevents duplicate insert on retry
            $table->unsignedInteger('units');
            $table->date('event_date'); // day-level granularity for aggregation
            $table->timestamp('created_at')->useCurrent();

            $table->index(['customer_id', 'event_date']); // most common query pattern
            $table->index(['merchant_id', 'event_date']); // dashboard queries
            // $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('usage_events');
    }
};
