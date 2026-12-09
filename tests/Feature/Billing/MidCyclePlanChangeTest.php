<?php

use App\Jobs\GenerateInvoiceJob;
use App\Models\Customer;
use App\Models\DailyUsage;
use App\Models\Merchant;
use App\Models\Plan;
use App\Models\Subscription;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Bus;

uses(RefreshDatabase::class);

test('mid-cycle plan upgrade splits invoice into two correctly prorated segments', function () {
    $merchant = Merchant::factory()->create();
    $customer = Customer::factory()->for($merchant)->create();

    $growthPlan = Plan::factory()->for($merchant)->create([
        'name' => 'Growth',
        'base_price' => 999.00,
        'included_units' => 250000,
        'overage_rate' => 0.05,
    ]);

    $premiumPlan = Plan::factory()->for($merchant)->create([
        'name' => 'Premium',
        'base_price' => 1999.00,
        'included_units' => 500000,
        'overage_rate' => 0.03,
    ]);

    // Sep 1-15: Growth plan
    $oldSub = Subscription::factory()->for($merchant)->for($customer)->for($growthPlan)->create([
        'started_at' => '2026-09-01',
        'ended_at' => '2026-09-15 23:59:59',
        'status' => 'superseded',
    ]);

    // Sep 16-30: Premium plan
    $newSub = Subscription::factory()->for($merchant)->for($customer)->for($premiumPlan)->create([
        'started_at' => '2026-09-16',
        'ended_at' => null,
        'status' => 'active',
    ]);

    // No usage-க்கு overage இல்லாம வைக்கலாம், proration மட்டும் இங்க test பண்றோம்
    DailyUsage::create([
        'merchant_id' => $merchant->id,
        'customer_id' => $customer->id,
        'usage_date' => '2026-09-05',
        'total_units' => 1000,
    ]);

    (new GenerateInvoiceJob($customer->id, '2026-09-01', '2026-09-30'))->handle(
        app(\App\Actions\Billing\BuildSubscriptionSegmentsAction::class),
        app(\App\Actions\Billing\CalculateSegmentBillingAction::class),
    );

    $invoice = $customer->invoices()->first();

    expect($invoice)->not->toBeNull()
        ->and((float) $invoice->base_amount)->toBe(1499.00) // 499.50 + 999.50
        ->and($invoice->lineItems)->toHaveCount(2); // usage இருந்தாலும் allowance-க்குள் இருக்கறதால overage line இல்ல

    $baseLines = $invoice->lineItems->where('type', 'base');
    expect($baseLines)->toHaveCount(2); // தற்போதைக்கு 1000 units usage segment 1-ல மட்டும் (Sep 5), segment 2-க்கு usage இல்ல, ஆனா base line எப்பவும் create ஆகும்
});