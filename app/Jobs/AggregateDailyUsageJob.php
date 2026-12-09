<?php

namespace App\Jobs;

use App\Models\DailyUsage;
use App\Models\UsageEvent;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class AggregateDailyUsageJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public $tries = 3;
    public $backoff = 30;
    public $timeout = 600; // 10 நிமிடம் — 50L+ rows scale-க்கு safety margin

    public function __construct(
        public ?string $date = null // null = yesterday process பண்ணும் (default cron use case)
    ) {}

    public function handle(): void
    {
        $targetDate = $this->date ?? now()->subDay()->toDateString();

        Log::info("Daily usage aggregation started for {$targetDate}");

        $processedCustomers = 0;

        // GROUP BY-ஐ database-லேயே பண்றோம் (usage_events index-ஐ use பண்ணி),
        // அப்புறம் resulting aggregate rows-ஐ chunk பண்ணி process பண்றோம்.
        // 50L+ raw rows scan ஆகாது — MySQL index (customer_id, event_date) மூலமா
        // நேரடியா aggregate பண்ணி, ஒரு customer-க்கு ஒரு row மட்டும் return ஆகும்.
        UsageEvent::query()
            ->select('customer_id', 'merchant_id', DB::raw('SUM(units) as total_units'))
            ->whereDate('event_date', $targetDate)
            ->groupBy('customer_id', 'merchant_id')
            ->orderBy('customer_id')
            ->chunk(1000, function ($rows) use ($targetDate, &$processedCustomers) {
                foreach ($rows as $row) {
                    // updateOrCreate = idempotent. Job இரண்டு முறை run ஆனாலும்
                    // (retry/manual rerun), duplicate row create ஆகாது —
                    // unique(customer_id, usage_date) constraint + upsert logic.
                    DailyUsage::updateOrCreate(
                        [
                            'customer_id' => $row->customer_id,
                            'usage_date'  => $targetDate,
                        ],
                        [
                            'merchant_id'  => $row->merchant_id,
                            'total_units'  => $row->total_units,
                        ]
                    );
                    $processedCustomers++;
                }
            });

        Log::info("Daily usage aggregation completed for {$targetDate}: {$processedCustomers} customers processed");
    }

    public function failed(\Throwable $exception): void
    {
        Log::error("Daily usage aggregation FAILED for {$this->date}: {$exception->getMessage()}");
    }
}