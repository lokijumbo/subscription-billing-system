<?php

namespace App\Actions\Billing;

use App\Models\SubscriptionSegment;
use Carbon\Carbon;

class CalculateSegmentBillingAction
{
    /**
     * @return array{prorated_base: float, overage: float, allowed_units: int}
     */
    public function execute(SubscriptionSegment $segment, Carbon $cycleStart, Carbon $cycleEnd): array
    {
        // Full billing cycle-ன் total days (e.g. Sep 1-30 = 30 days)
        $totalDaysInCycle = $cycleStart->diffInDays($cycleEnd) + 1;

        // இந்த segment எத்தனை days இந்த cycle-க்குள் active-ஆ இருந்ததுனு
        $segmentStart = Carbon::parse($segment->segment_start);
        $segmentEnd = Carbon::parse($segment->segment_end);
        $daysInSegment = $segmentStart->diffInDays($segmentEnd) + 1;

        // Base price proration — day-based (brief-ல exact formula சொல்லலை,
        // day-based proration தான் industry-standard simplest approach,
        // README-ல இதை assumption-ஆ document பண்ணணும்)
        $proratedBase = round(
            ((float) $segment->base_price_snapshot) * ($daysInSegment / $totalDaysInCycle),
            2
        );

        // Allowance-உம் proportion-ஆ split ஆகும் — full month allowance-ஐ
        // segment days-க்கு ஏத்தமாதிரி scale பண்றோம்
        $allowedUnits = (int) floor(
            $segment->included_units_snapshot * ($daysInSegment / $totalDaysInCycle)
        );

        $overageUnits = max(0, $segment->usage_units - $allowedUnits);
        $overageAmount = round($overageUnits * (float) $segment->overage_rate_snapshot, 2);

        // Segment record-ஐயே update பண்ணி computed values save பண்ணு
        $segment->update([
            'prorated_base_amount' => $proratedBase,
            'overage_amount'       => $overageAmount,
        ]);

        return [
            'prorated_base' => $proratedBase,
            'overage'       => $overageAmount,
            'allowed_units' => $allowedUnits,
        ];
    }
}