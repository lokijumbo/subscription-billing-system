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
        Schema::create('subscription_segments', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('subscription_id');
            $table->foreign('subscription_id')->references('id')->on('subscriptions')->onDelete('cascade');
            $table->unsignedBigInteger('customer_id');
            $table->foreign('customer_id')->references('id')->on('customers')->onDelete('cascade');

            // Segment boundary — invoice period-க்குள் இந்த plan எத்தனை நாள் active-ஆ இருந்ததுனு
            $table->date('segment_start');
            $table->date('segment_end');

            // Snapshot of plan pricing AT THAT TIME (plan price மாறினாலும் இது மாறாது)
            $table->decimal('base_price_snapshot', 10, 2);
            $table->unsignedBigInteger('included_units_snapshot');
            $table->decimal('overage_rate_snapshot', 10, 4);

            // Computed values for this segment
            $table->unsignedBigInteger('usage_units')->default(0);
            $table->decimal('prorated_base_amount', 12, 2)->default(0);
            $table->decimal('overage_amount', 12, 2)->default(0);
            $table->timestamps();
$table->index(['customer_id', 'segment_start', 'segment_end'], 'sub_segments_customer_period_idx');

            // $table->index(['customer_id', 'segment_start', 'segment_end']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('subscription_segments');
    }
};
