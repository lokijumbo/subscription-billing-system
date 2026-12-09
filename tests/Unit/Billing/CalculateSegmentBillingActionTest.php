<?php

use App\Actions\Billing\CalculateSegmentBillingAction;
use App\Models\Customer;
use App\Models\Merchant;
use App\Models\Plan;
use App\Models\Subscription;
use App\Models\SubscriptionSegment;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

function makeSegment(array $overrides = []): SubscriptionSegment
{
    $merchant = Merchant::factory()->create();
    $plan = Plan::factory()->for($merchant)->create([
        'base_price' => 1000.00,
        'included_units' => 100000,
        'overage_rate' => 0.05,
    ]);
    $customer = Customer::factory()->for($merchant)->create();
    $subscription = Subscription::factory()
        ->for($merchant)->for($customer)->for($plan)
        ->create();

    return SubscriptionSegment::create(array_merge([
        'subscription_id' => $subscription->id,
        'customer_id' => $customer->id,
        'segment_start' => '2026-09-01',
        'segment_end' => '2026-09-30',
        'base_price_snapshot' => $plan->base_price,
        'included_units_snapshot' => $plan->included_units,
        'overage_rate_snapshot' => $plan->overage_rate,
        'usage_units' => 0,
    ], $overrides));
}

test('full month segment gets full base price, no proration', function () {
    $segment = makeSegment(['usage_units' => 50000]); // allowance-க்குள் usage

    $result = (new CalculateSegmentBillingAction())->execute(
        $segment,
        Carbon::parse('2026-09-01'),
        Carbon::parse('2026-09-30'),
    );

    expect($result['prorated_base'])->toBe(1000.00)
        ->and($result['overage'])->toBe(0.0)
        ->and($result['allowed_units'])->toBe(100000);
});

test('half-month segment gets 50% prorated base and 50% allowance', function () {
    $segment = makeSegment([
        'segment_start' => '2026-09-16', // 15 days of a 30-day cycle
        'segment_end' => '2026-09-30',
        'usage_units' => 40000,
    ]);

    $result = (new CalculateSegmentBillingAction())->execute(
        $segment,
        Carbon::parse('2026-09-01'),
        Carbon::parse('2026-09-30'),
    );

    // 15/30 = 50%
    expect($result['prorated_base'])->toBe(500.00)
        ->and($result['allowed_units'])->toBe(50000); // 100000 × 50%
});

test('usage exactly at allowance boundary produces zero overage', function () {
    $segment = makeSegment(['usage_units' => 100000]); // exactly equal to allowance

    $result = (new CalculateSegmentBillingAction())->execute(
        $segment,
        Carbon::parse('2026-09-01'),
        Carbon::parse('2026-09-30'),
    );

    expect($result['overage'])->toBe(0.0);
});

test('usage one unit over allowance charges exactly one unit of overage', function () {
    $segment = makeSegment(['usage_units' => 100001]); // 1 unit over

    $result = (new CalculateSegmentBillingAction())->execute(
        $segment,
        Carbon::parse('2026-09-01'),
        Carbon::parse('2026-09-30'),
    );

    // 1 unit × ₹0.05 overage rate
    expect($result['overage'])->toBe(0.05);
});

test('large overage is calculated correctly', function () {
    $segment = makeSegment(['usage_units' => 150000]); // 50,000 units over

    $result = (new CalculateSegmentBillingAction())->execute(
        $segment,
        Carbon::parse('2026-09-01'),
        Carbon::parse('2026-09-30'),
    );

    // 50,000 × ₹0.05 = ₹2,500
    expect($result['overage'])->toBe(2500.0);
});

test('zero usage produces zero overage regardless of allowance', function () {
    $segment = makeSegment(['usage_units' => 0]);

    $result = (new CalculateSegmentBillingAction())->execute(
        $segment,
        Carbon::parse('2026-09-01'),
        Carbon::parse('2026-09-30'),
    );

    expect($result['overage'])->toBe(0.0);
});