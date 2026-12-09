<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class UsageEvent extends Model
{
    use HasFactory;
    public $timestamps = false; // created_at மட்டும், immutable record

    protected $fillable = [
        'merchant_id', 'customer_id', 'idempotency_key', 'units', 'event_date',
    ];

    protected $casts = [
        'event_date' => 'date',
        'created_at' => 'datetime',
    ];

    public function merchant(): BelongsTo
    {
        return $this->belongsTo(Merchant::class);
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }
}