<?php

namespace App\Http\Controllers\Web;

use App\Actions\Dashboard\GetMerchantDashboardAction;
use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Models\Merchant;
use App\Models\Plan;
use App\Models\Subscription;
use Illuminate\Http\Request;
use App\Actions\Billing\BuildSubscriptionSegmentsAction;
use App\Actions\Billing\CalculateSegmentBillingAction;
use App\Jobs\AggregateDailyUsageJob;
use App\Jobs\GenerateInvoiceJob;
use App\Models\Invoice;
use Carbon\Carbon;

class MerchantPanelController extends Controller
{
    public function generateInvoice(
        Request $request,
        Customer $customer,
        BuildSubscriptionSegmentsAction $buildSegments,
        CalculateSegmentBillingAction $calculateBilling,
    ) 
    {
        $this->requireMerchantOwner($request);
        $merchant = $this->currentMerchant($request);
        abort_unless($customer->merchant_id === $merchant->id, 403);

        (new AggregateDailyUsageJob(now()->toDateString()))->handle();
        $cycleStart = now()->startOfMonth();
        $cycleEnd = now()->endOfMonth();
        // Demo/manual regenerate — existing invoice இருந்தா draft-க்கு reset பண்ணி
        // recompute பண்றோம். Production API-ல இந்த reset explicit "reopen invoice"
        // action-ஆ இருக்கணும், இங்க demo simplicity-க்காக நேரடியா பண்றோம்.
        Invoice::where('customer_id', $customer->id)
            ->where('billing_period_start', $cycleStart->toDateString())
            ->where('billing_period_end', $cycleEnd->toDateString())
            ->update(['status' => 'draft']);
        $job = new GenerateInvoiceJob($customer->id, $cycleStart->toDateString(), $cycleEnd->toDateString());
        $job->handle($buildSegments, $calculateBilling);
        $invoice = Invoice::where('customer_id', $customer->id)
            ->where('billing_period_start', $cycleStart->toDateString())
            ->first();
        return view('panel.merchant.invoice', [
            'customer' => $customer,
            'invoice' => $invoice,
        ]);
    }
    private function requireMerchantOwner(Request $request): void
    {
        abort_unless($request->user()->isMerchantOwner(), 403, 'Merchant access only.');
    }
    private function currentMerchant(Request $request): ?Merchant
    {
        return Merchant::where('user_id', $request->user()->id)->first();
    }
    public function setup(Request $request)
    {
        $this->requireMerchantOwner($request);
        if ($this->currentMerchant($request)) {
            return redirect()->route('merchant.dashboard');
        }
        return view('panel.merchant.setup');
    }
    public function storeSetup(Request $request)
    {
        $this->requireMerchantOwner($request);
        $data = $request->validate(['company_name' => ['required', 'string', 'max:255']]);
        Merchant::create([
            'company_name' => $data['company_name'],
            'user_id' => $request->user()->id,
        ]);
        return redirect()->route('merchant.dashboard');
    }

    public function dashboard(Request $request, GetMerchantDashboardAction $action)
    {
        $this->requireMerchantOwner($request);
        $merchant = $this->currentMerchant($request);
        if (! $merchant) {
            return redirect()->route('merchant.setup');
        }
        return view('panel.merchant.dashboard', [
            'merchant' => $merchant,
            'data' => $action->execute($merchant),
        ]);
    }

    public function plans(Request $request)
    {
        $this->requireMerchantOwner($request);
        $merchant = $this->currentMerchant($request);
        abort_unless($merchant, 404);
        return view('panel.merchant.plans', [
            'merchant' => $merchant,
            'plans' => $merchant->plans()->latest()->get(),
        ]);
    }

    public function storePlan(Request $request)
    {
        $this->requireMerchantOwner($request);
        $merchant = $this->currentMerchant($request);
        abort_unless($merchant, 404);
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'base_price' => ['required', 'numeric', 'min:0'],
            'billing_cycle' => ['required', 'in:monthly,yearly'],
            'included_units' => ['required', 'integer', 'min:0'],
            'overage_rate' => ['required', 'numeric', 'min:0'],
        ]);
        Plan::create(array_merge($data, ['merchant_id' => $merchant->id]));
        return redirect()->route('merchant.plans')->with('status', 'Plan created.');
    }
    // public function updatePlan(Request $request,$id)
    // {
    //     $this->requireMerchantOwner($request);
    //     $merchant = $this->currentMerchant($request);
    //     abort_unless($merchant, 404);
    //     $data = $request->validate([
    //         'name' => ['required', 'string', 'max:255'],
    //         'base_price' => ['required', 'numeric', 'min:0'],
    //         'billing_cycle' => ['required', 'in:monthly,yearly'],
    //         'included_units' => ['required', 'integer', 'min:0'],
    //         'overage_rate' => ['required', 'numeric', 'min:0'],
    //     ]);
    //     // Plan::create(array_merge($data, ['merchant_id' => $merchant->id]));

    //     Plan::where('merchant_id', $merchant->id)
    //         ->where('id', $id)->where('status', 'active')
    //         ->update($data);


    //     return redirect()->route('merchant.plans')->with('status', 'Plan Update.');
    // }

    public function customers(Request $request)
    {
        $this->requireMerchantOwner($request);
        $merchant = $this->currentMerchant($request);
        abort_unless($merchant, 404);
        return view('panel.merchant.customers', [
            'merchant' => $merchant,
            'customers' => $merchant->customers()->with('activeSubscription.plan')->get(),
        ]);
    }

    public function createSubscription(Request $request)
    {
        $this->requireMerchantOwner($request);
        $merchant = $this->currentMerchant($request);
        abort_unless($merchant, 404);
        return view('panel.merchant.subscription_create', [
            'merchant' => $merchant,
            'customers' => $merchant->customers,
            'plans' => $merchant->plans()->where('active', true)->get(),
        ]);
    }

    public function storeSubscription(Request $request)
    {
        $this->requireMerchantOwner($request);
        $merchant = $this->currentMerchant($request);
        abort_unless($merchant, 404);
        $data = $request->validate([
            'customer_id' => ['required', 'exists:customers,id'],
            'plan_id' => ['required', 'exists:plans,id'],
        ]);
        $customer = Customer::where('id', $data['customer_id'])
            ->where('merchant_id', $merchant->id)
            ->firstOrFail();
        Subscription::where('customer_id', $customer->id)
            ->where('status', 'active')
            ->update(['status' => 'superseded', 'ended_at' => now()->subSecond()]);
        Subscription::create([
            'merchant_id' => $merchant->id,
            'customer_id' => $customer->id,
            'plan_id' => $data['plan_id'],
            'status' => 'active',
            'started_at' => now(),
        ]);
        return redirect()->route('merchant.customers')->with('status', 'Subscription assigned.');
    }
}


