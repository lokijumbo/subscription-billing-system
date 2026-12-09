<?php

namespace Database\Seeders;

use App\Models\Customer;
use App\Models\Merchant;
use App\Models\Plan;
use App\Models\Subscription;
use App\Models\UsageEvent;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // 1. Super Admin
        $admin = User::factory()->superAdmin()->create([
            'name' => 'Super Admin',
            'email' => 'admin@example.com',
        ]);

        // 2. Merchant-owner user + Merchant
        $ownerUser = User::factory()->merchant()->create([
            'name' => 'Acme Owner',
            'email' => 'owner@acme.test',
        ]);

        $merchant = Merchant::create([
            'company_name' => 'Acme Corp',
            'user_id' => $ownerUser->id,
        ]);

        // 3. Plan
        $plan = Plan::create([
            'merchant_id' => $merchant->id,
            'name' => 'Growth',
            'base_price' => 999.00,
            'billing_cycle' => 'monthly',
            'included_units' => 250000,
            'overage_rate' => 0.05,
        ]);

        // 4. Customer-user + Customer
        $customerUser = User::factory()->create([
            'name' => 'Beta Retail Contact',
            'email' => 'beta@example.com',
        ]);

        $customer = Customer::create([
            'merchant_id' => $merchant->id,
            'user_id' => $customerUser->id,
            'name' => 'Beta Retail',
            'email' => 'beta@example.com',
        ]);

        // 5. Subscription (billing cycle-ன் தொடக்கத்திலிருந்தே active)
        $subscription = Subscription::create([
            'merchant_id' => $merchant->id,
            'customer_id' => $customer->id,
            'plan_id' => $plan->id,
            'status' => 'active',
            'started_at' => now()->startOfMonth(),
        ]);

        // 6. Sample usage events — இன்னைக்கு தேதிக்கு
        for ($i = 1; $i <= 5; $i++) {
            UsageEvent::create([
                'merchant_id' => $merchant->id,
                'customer_id' => $customer->id,
                'idempotency_key' => (string) Str::uuid(),
                'units' => rand(50, 500),
                'event_date' => now()->toDateString(),
            ]);
        }

        // 7. API token — output-ல காட்டுவோம், curl test-க்கு உபயோகப்படும்
        $token = $customerUser->createToken('seed-test-token')->plainTextToken;

        $this->command->info("=== Seed Data Created ===");
        $this->command->info("Merchant: {$merchant->company_name} (ID: {$merchant->id})");
        $this->command->info("Plan: {$plan->name} (ID: {$plan->id})");
        $this->command->info("Customer: {$customer->name} (ID: {$customer->id})");
        $this->command->info("Subscription ID: {$subscription->id}");
        $this->command->info("Customer API Token: {$token}");
    }
}