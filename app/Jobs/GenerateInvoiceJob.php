<?php

namespace App\Jobs;

use App\Actions\Billing\BuildSubscriptionSegmentsAction;
use App\Actions\Billing\CalculateSegmentBillingAction;
use App\Models\Customer;
use App\Models\Invoice;
use App\Models\InvoiceLineItem;
use Carbon\Carbon;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class GenerateInvoiceJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public $tries = 3;
    public $backoff = 30;

    public function __construct(
        public int $customerId,
        public string $periodStart, // 'Y-m-d'
        public string $periodEnd,   // 'Y-m-d'
    ) {}

    public function handle(
        BuildSubscriptionSegmentsAction $buildSegments,
        CalculateSegmentBillingAction $calculateBilling,
    ): void {
        $customer = Customer::findOrFail($this->customerId);
        $cycleStart = Carbon::parse($this->periodStart);
        $cycleEnd = Carbon::parse($this->periodEnd);

        DB::transaction(function () use ($customer, $cycleStart, $cycleEnd, $buildSegments, $calculateBilling) {

            // Idempotent — invoice ஏற்கனவே இந்த period-க்கு இருந்தா, duplicate create பண்ணாது
            $invoice = Invoice::firstOrNew([
                'customer_id'           => $customer->id,
                'billing_period_start'  => $cycleStart->toDateString(),
                'billing_period_end'    => $cycleEnd->toDateString(),
            ]);

            if ($invoice->exists && $invoice->status !== 'draft') {
                Log::info("Invoice already finalized for customer {$customer->id}, period {$this->periodStart} — skipping.");
                return;
            }

            $segments = $buildSegments->execute($customer, $cycleStart, $cycleEnd);

            $totalBase = 0;
            $totalOverage = 0;
            $lineItems = [];

            foreach ($segments as $segment) {
                $result = $calculateBilling->execute($segment, $cycleStart, $cycleEnd);

                $totalBase += $result['prorated_base'];
                $totalOverage += $result['overage'];

                $planName = $segment->subscription->plan->name;

                $lineItems[] = [
                    'subscription_segment_id' => $segment->id,
                    'type'        => 'base',
                    'description' => "{$planName} plan ({$segment->segment_start} to {$segment->segment_end}) - Base (prorated)",
                    'quantity'    => null,
                    'unit_price'  => null,
                    'amount'      => $result['prorated_base'],
                ];

                if ($result['overage'] > 0) {
                    $overageUnits = max(0, $segment->usage_units - $result['allowed_units']);
                    $lineItems[] = [
                        'subscription_segment_id' => $segment->id,
                        'type'        => 'overage',
                        'description' => "{$planName} plan overage ({$overageUnits} units over allowance)",
                        'quantity'    => $overageUnits,
                        'unit_price'  => $segment->overage_rate_snapshot,
                        'amount'      => $result['overage'],
                    ];
                }
            }

            $invoice->fill([
                'base_amount'    => $totalBase,
                'overage_amount' => $totalOverage,
                'total_amount'   => $totalBase + $totalOverage,
                'status'         => 'finalized',
            ])->save();

            // Old line items clear பண்ணி புது ones insert பண்ணு (re-run safe)
            $invoice->lineItems()->delete();
            foreach ($lineItems as $item) {
                $item['invoice_id'] = $invoice->id;
                InvoiceLineItem::create($item);
            }

            Log::info("Invoice #{$invoice->id} generated for customer {$customer->id}: total ₹{$invoice->total_amount}");
        });
    }
}