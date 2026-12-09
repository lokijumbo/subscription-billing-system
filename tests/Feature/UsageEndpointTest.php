<?php

use App\Models\Customer;
use App\Models\Merchant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('duplicate idempotency key does not create a second usage event', function () {
    $merchant = Merchant::factory()->create();
    $customerUser = User::factory()->create();
    $customer = Customer::factory()->for($merchant)->create(['user_id' => $customerUser->id]);

    $payload = ['idempotency_key' => 'test-key-abc', 'units' => 100];

    $response1 = $this->actingAs($customerUser, 'sanctum')
        ->postJson('/api/usage', $payload);

    $response1->assertStatus(201)->assertJson(['replayed' => false]);

    $response2 = $this->actingAs($customerUser, 'sanctum')
        ->postJson('/api/usage', $payload);

    $response2->assertStatus(200)->assertJson(['replayed' => true]);

    expect(\App\Models\UsageEvent::count())->toBe(1);
});

test('different idempotency keys create separate usage events', function () {
    $merchant = Merchant::factory()->create();
    $customerUser = User::factory()->create();
    $customer = Customer::factory()->for($merchant)->create(['user_id' => $customerUser->id]);

    $this->actingAs($customerUser, 'sanctum')
        ->postJson('/api/usage', ['idempotency_key' => 'key-1', 'units' => 50])
        ->assertStatus(201);

    $this->actingAs($customerUser, 'sanctum')
        ->postJson('/api/usage', ['idempotency_key' => 'key-2', 'units' => 75])
        ->assertStatus(201);

    expect(\App\Models\UsageEvent::count())->toBe(2);
});