<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('invoices', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('customer_id');
            $table->foreign('customer_id')->references('id')->on('customers')->onDelete('cascade');
            $table->date('billing_period_start');
            $table->date('billing_period_end');
            $table->decimal('base_amount', 12, 2)->default(0);
            $table->decimal('overage_amount', 12, 2)->default(0);
            $table->decimal('total_amount', 12, 2)->default(0);
            $table->enum('status', ['draft', 'finalized', 'paid'])->default('draft');
            $table->timestamps();

            $table->unique(
                ['customer_id', 'billing_period_start', 'billing_period_end'],
                'invoices_customer_billing_period_unique'
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('invoices');
    }
};