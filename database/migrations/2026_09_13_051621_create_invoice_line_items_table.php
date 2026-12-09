<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('invoice_line_items', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('invoice_id');
            $table->foreign('invoice_id')->references('id')->on('invoices')->onDelete('cascade');
            $table->unsignedBigInteger('subscription_segment_id')->nullable();
            $table->foreign('subscription_segment_id')->references('id')->on('subscription_segments')->nullOnDelete();

            $table->enum('type', ['base', 'overage', 'proration_credit']);
            $table->string('description'); // e.g. "Growth Plan (Sep 1-15) - Base"
            $table->unsignedBigInteger('quantity')->nullable(); // units, for overage lines
            $table->decimal('unit_price', 10, 4)->nullable();
            $table->decimal('amount', 12, 2);

            $table->timestamps();

            $table->index('invoice_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('invoice_line_items');
    }
};