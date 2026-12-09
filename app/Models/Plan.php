<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Support\Facades\Cache;

class Plan extends Model
{
    use HasFactory;
    protected $fillable = [
        'merchant_id', 'name', 'base_price', 'billing_cycle',
        'included_units', 'overage_rate', 'active',
    ];

    protected $casts = [
        'base_price'      => 'decimal:2',
        'overage_rate'    => 'decimal:4',
        'included_units'  => 'integer',
        'active'          => 'boolean',
    ];

    public function merchant(): BelongsTo
    {
        return $this->belongsTo(Merchant::class);
    }

    public function subscriptions(): HasMany
    {
        return $this->hasMany(Subscription::class);
    }
    protected static function booted(): void
    {
        static::updated(function (Plan $plan) {
            Cache::forget("plan:{$plan->id}");
        });

        static::deleted(function (Plan $plan) {
            Cache::forget("plan:{$plan->id}");
        });
    }

    
    public static function findCached(int $id): ?self
    {
        return Cache::remember(
            "plan:{$id}",
            now()->addMinutes(10),
            fn () => static::find($id)
        );
    }

}