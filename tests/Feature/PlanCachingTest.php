<?php

use App\Models\Plan;
use Illuminate\Support\Facades\Cache;

test('plan lookup is cached after first call', function () {
    $plan = Plan::factory()->create(['base_price' => 1000.00]);

    Plan::findCached($plan->id);

    expect(Cache::has("plan:{$plan->id}"))->toBeTrue();
});

test('updating a plan invalidates its cache', function () {
    $plan = Plan::factory()->create(['base_price' => 1000.00]);

    Plan::findCached($plan->id); // populate cache
    expect(Cache::has("plan:{$plan->id}"))->toBeTrue();

    $plan->update(['base_price' => 1500.00]);

    expect(Cache::has("plan:{$plan->id}"))->toBeFalse();
});

test('cached plan reflects updated price after invalidation', function () {
    $plan = Plan::factory()->create(['base_price' => 1000.00]);

    Plan::findCached($plan->id);
    $plan->update(['base_price' => 1500.00]);

    $freshPlan = Plan::findCached($plan->id);

    expect((float) $freshPlan->base_price)->toBe(1500.00);
});