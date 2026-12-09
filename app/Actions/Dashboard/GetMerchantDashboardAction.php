<?php

namespace App\Actions\Dashboard;

use App\Models\Customer;
use App\Models\Merchant;
use Carbon\Carbon;
use Illuminate\Support\Facades\Cache;

class GetMerchantDashboardAction
{
    public function execute(Merchant $merchant): array
    {
        $now = Carbon::now();
        $cycleStart = $now->copy()->startOfMonth();
        $cycleEnd = $now->copy()->endOfMonth();
        $lastMonthStart = $now->copy()->subMonthNoOverflow()->startOfMonth();
        $lastMonthEnd = $now->copy()->subMonthNoOverflow()->endOfMonth();

        return [
            'active_plan_summary'     => $this->activePlanSummary($merchant),
            'current_cycle_usage'     => $this->currentCycleUsage($merchant, $cycleStart, $cycleEnd),
            'top_customers'           => $this->topCustomersByUsage($merchant, $cycleStart, $cycleEnd),
            'projected_overage_revenue' => $this->projectedOverageRevenue($merchant, $cycleStart, $cycleEnd, $now),
            'churn_risk_customers'    => $this->churnRiskCustomers($merchant, $cycleStart, $cycleEnd, $lastMonthStart, $lastMonthEnd),
        ];
    }

    /**
     * Wireframe-ல "Active Plan — Growth, monthly" panel-க்கு.
     * Merchant-க்கு பல plans இருக்கலாம், அதனால இங்க most-subscribed active plan காட்டுறோம்.
     */
    private function activePlanSummary(Merchant $merchant): ?array
    {
        $plan = $merchant->plans()
            ->where('active', true)
            ->withCount(['subscriptions' => fn ($q) => $q->where('status', 'active')])
            ->orderByDesc('subscriptions_count')
            ->first();

        return $plan ? [
            'name'           => $plan->name,
            'billing_cycle'  => $plan->billing_cycle,
            'base_price'     => (float) $plan->base_price,
            'included_units' => $plan->included_units,
        ] : null;
    }

    /**
     * Wireframe-ல "Current Cycle Usage — 184,320 / 250,000 units" panel-க்கு.
     * Merchant-ன் எல்லா customers-ன் total usage vs அவங்க plan allowances sum.
     */
    private function currentCycleUsage(Merchant $merchant, Carbon $cycleStart, Carbon $cycleEnd): array
    {
        $totalUsage = $merchant->dailyUsages()
            ->whereBetween('usage_date', [$cycleStart->toDateString(), $cycleEnd->toDateString()])
            ->sum('total_units');

        $totalAllowance = $merchant->customers()
            ->with('activeSubscription.plan')
            ->get()
            ->sum(fn ($c) => $c->activeSubscription?->plan?->included_units ?? 0);

        return [
            'used'      => (int) $totalUsage,
            'allowance' => (int) $totalAllowance,
        ];
    }

    /**
     * Wireframe-ல "Top 5 Customers by Usage (this cycle)" table-க்கு.
     */
    private function topCustomersByUsage(Merchant $merchant, Carbon $cycleStart, Carbon $cycleEnd): array
    {
        $rows = $merchant->dailyUsages()
            ->selectRaw('customer_id, SUM(total_units) as usage_total')
            ->whereBetween('usage_date', [$cycleStart->toDateString(), $cycleEnd->toDateString()])
            ->groupBy('customer_id')
            ->orderByDesc('usage_total')
            ->limit(5)
            ->get();

        return $rows->map(function ($row) {
            $customer = Customer::with('activeSubscription.plan')->find($row->customer_id);
            $allowance = $customer?->activeSubscription?->plan?->included_units ?? 0;

            return [
                'customer_id'      => $row->customer_id,
                'customer_name'    => $customer?->name ?? 'Unknown',
                'usage'            => (int) $row->usage_total,
                'percent_of_allowance' => $allowance > 0
                    ? round(($row->usage_total / $allowance) * 100, 1)
                    : null,
            ];
        })->toArray();
    }

    /**
     * Wireframe-ல "Projected Overage Revenue — ₹42,600" panel-க்கு.
     *
     * Assumption (README-ல document பண்ணணும்): Simple linear projection —
     * "இதுவரைக்கும் cycle-ல எத்தனை % days கடந்துடுச்சு" என்பதை base பண்ணி,
     * current usage-ஐ full-month-க்கு extrapolate பண்றோம், அப்புறம் overage கணக்கு.
     * மேலும் precise approach (weighted daily average, seasonality) — "what I'd do
     * with more time" section-ல README-ல note பண்ணுங்க.
     */
    private function projectedOverageRevenue(Merchant $merchant, Carbon $cycleStart, Carbon $cycleEnd, Carbon $now): float
    {
        $daysElapsed = max(1, $cycleStart->diffInDays($now) + 1);
        $totalDaysInCycle = $cycleStart->diffInDays($cycleEnd) + 1;
        $progressRatio = min(1, $daysElapsed / $totalDaysInCycle);

        $customers = $merchant->customers()->with('activeSubscription.plan')->get();

        $projectedOverage = 0.0;

        foreach ($customers as $customer) {
            $plan = $customer->activeSubscription?->plan;
            if (! $plan) {
                continue;
            }

            $usageSoFar = $customer->dailyUsages()
                ->whereBetween('usage_date', [$cycleStart->toDateString(), $now->toDateString()])
                ->sum('total_units');

            // Linear projection — run-rate-ஐ full cycle-க்கு extrapolate பண்றோம்
            $projectedUsage = $progressRatio > 0 ? ($usageSoFar / $progressRatio) : $usageSoFar;

            $projectedOverageUnits = max(0, $projectedUsage - $plan->included_units);
            $projectedOverage += $projectedOverageUnits * (float) $plan->overage_rate;
        }

        return round($projectedOverage, 2);
    }

    /**
     * Wireframe-ல "Churn Risk (usage ↓ >50% MoM)" panel-க்கு.
     */
    private function churnRiskCustomers(
        Merchant $merchant,
        Carbon $cycleStart,
        Carbon $cycleEnd,
        Carbon $lastMonthStart,
        Carbon $lastMonthEnd,
    ): array {
        $customers = $merchant->customers()->get();
        $atRisk = [];

        foreach ($customers as $customer) {
            $currentUsage = $customer->dailyUsages()
                ->whereBetween('usage_date', [$cycleStart->toDateString(), $cycleEnd->toDateString()])
                ->sum('total_units');

            $previousUsage = $customer->dailyUsages()
                ->whereBetween('usage_date', [$lastMonthStart->toDateString(), $lastMonthEnd->toDateString()])
                ->sum('total_units');

            // முந்தின மாசம் usage இல்லைனா (புது customer), churn-risk calculation-க்கு meaningless — skip
            if ($previousUsage <= 0) {
                continue;
            }

            $dropPercent = (($previousUsage - $currentUsage) / $previousUsage) * 100;

            if ($dropPercent > 50) {
                $atRisk[] = [
                    'customer_id'   => $customer->id,
                    'customer_name' => $customer->name,
                    'drop_percent'  => round($dropPercent, 1),
                ];
            }
        }

        usort($atRisk, fn ($a, $b) => $b['drop_percent'] <=> $a['drop_percent']);

        return $atRisk;
    }
}