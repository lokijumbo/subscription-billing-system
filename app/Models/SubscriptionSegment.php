<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class SubscriptionSegment extends Model
{
    use HasFactory;
    protected $fillable = [
        'subscription_id', 'customer_id', 'segment_start', 'segment_end',
        'base_price_snapshot', 'included_units_snapshot', 'overage_rate_snapshot',
        'usage_units', 'prorated_base_amount', 'overage_amount',
    ];

    protected $casts = [
        'segment_start'           => 'date',
        'segment_end'             => 'date',
        'base_price_snapshot'     => 'decimal:2',
        'overage_rate_snapshot'   => 'decimal:4',
        'prorated_base_amount'    => 'decimal:2',
        'overage_amount'          => 'decimal:2',
    ];

    public function subscription(): BelongsTo
    {
        return $this->belongsTo(Subscription::class);
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }
}