<?php

namespace App\Actions\Billing;

use App\Models\Customer;
use App\Models\SubscriptionSegment;
use Carbon\Carbon;

class BuildSubscriptionSegmentsAction
{
    /**
     * Billing period-க்குள் customer-ன் subscription history-ஐ segments-ஆ split பண்ணி,
     * ஒவ்வொரு segment-க்கும் plan pricing snapshot + usage எடுத்து SubscriptionSegment
     * rows create பண்ணும். Idempotent — period-க்கு already segments இருந்தா delete
     * பண்ணி மறுபடியும் build பண்ணும் (invoice இன்னும் draft-ஆ இருந்தால் மட்டும் safe).
     */
    public function execute(Customer $customer, Carbon $periodStart, Carbon $periodEnd): array
    {
        // Billing period-ஐ overlap பண்ற எல்லா subscriptions-ஐயும் எடு (started_at <= periodEnd
        // AND (ended_at is null OR ended_at >= periodStart))
        $subscriptions = $customer->subscriptions()
            ->with('plan')
            ->where('started_at', '<=', $periodEnd)
            ->where(function ($q) use ($periodStart) {
                $q->whereNull('ended_at')->orWhere('ended_at', '>=', $periodStart);
            })
            ->orderBy('started_at')
            ->get();

        $segments = [];

        foreach ($subscriptions as $subscription) {
            // Segment boundary-ஐ billing period-க்குள் clamp பண்ணு
            $segmentStart = Carbon::parse($subscription->started_at)->max($periodStart)->startOfDay();
            $segmentEnd = $subscription->ended_at
                ? Carbon::parse($subscription->ended_at)->min($periodEnd)->endOfDay()
                : $periodEnd->copy()->endOfDay();

            if ($segmentStart->gt($segmentEnd)) {
                continue; // invalid/zero-length segment, skip
            }

            $plan = $subscription->plan;

            // Segment-க்குள் usage sum பண்ணு (daily_usages pre-aggregated table use பண்றோம்)
            $usageUnits = $customer->dailyUsages()
                ->whereBetween('usage_date', [$segmentStart->toDateString(), $segmentEnd->toDateString()])
                ->sum('total_units');

            $segments[] = SubscriptionSegment::updateOrCreate(
                [
                    'subscription_id' => $subscription->id,
                    'segment_start'   => $segmentStart->toDateString(),
                    'segment_end'     => $segmentEnd->toDateString(),
                ],
                [
                    'customer_id'               => $customer->id,
                    'base_price_snapshot'       => $plan->base_price,
                    'included_units_snapshot'   => $plan->included_units,
                    'overage_rate_snapshot'     => $plan->overage_rate,
                    'usage_units'                => $usageUnits,
                ]
            );
        }

        return $segments;
    }
}