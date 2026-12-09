<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Models\Plan;
use App\Models\Subscription;
use App\Actions\Usage\RecordUsageAction;
use App\DTOs\UsageEventDTO;
use Illuminate\Support\Str;
use Illuminate\Http\Request;

class PlanMarketplaceController extends Controller
{
    public function myUsage(Request $request)
    {
        $customers = Customer::where('user_id', $request->user()->id)
            ->with(['activeSubscription.plan', 'merchant'])
            ->get();
        return view('panel.customer.usage', ['customers' => $customers]);
    }
    public function submitUsage(Request $request, RecordUsageAction $action)
    {
        $data = $request->validate([
            'customer_id' => ['required', 'exists:customers,id'],
            'units' => ['required', 'integer', 'min:1'],
        ]);
        $customer = Customer::where('id', $data['customer_id'])
            ->where('user_id', $request->user()->id)
            ->firstOrFail();
        $dto = new UsageEventDTO(
            merchantId: $customer->merchant_id,
            customerId: $customer->id,
            idempotencyKey: (string) Str::uuid(),
            units: $data['units'],
            eventDate: now()->toDateString(),
        );
        $result = $action->execute($dto);
        return redirect()->route('plans.usage')
            ->with('status', "Recorded {$data['units']} units (event #{$result['event']->id}).");
    }
    public function index(Request $request)
    {
        $plans = Plan::with('merchant')->where('active', true)->get();
        $myActiveSubs = Customer::where('user_id', $request->user()->id)
            ->with('activeSubscription.plan')
            ->get()
            ->pluck('activeSubscription')
            ->filter();
        return view('panel.customer.plans', [
            'plans' => $plans,
            'myActiveSubs' => $myActiveSubs,
        ]);
    }
    public function subscribe(Request $request, Plan $plan)
    {
        $user = $request->user();
        $customer = Customer::firstOrCreate(
            ['merchant_id' => $plan->merchant_id, 'user_id' => $user->id],
            ['name' => $user->name, 'email' => $user->email]
        );
        $existingActive = Subscription::where('customer_id', $customer->id)
            ->where('status', 'active')
            ->first();
        if ($existingActive && $existingActive->plan_id === $plan->id) {
            return redirect()->route('plans.index')->with('status', "Already subscribed to {$plan->name}.");
        }
        if ($existingActive) {
            $existingActive->update(['status' => 'superseded', 'ended_at' => now()->subSecond()]);
        }
        Subscription::create([
            'merchant_id' => $plan->merchant_id,
            'customer_id' => $customer->id,
            'plan_id' => $plan->id,
            'status' => 'active',
            'started_at' => now(),
        ]);
        return redirect()->route('plans.index')->with('status', "Subscribed to {$plan->name}.");
    }
}