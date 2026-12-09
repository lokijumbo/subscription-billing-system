<?php

namespace App\DTOs;

use App\Http\Requests\RecordUsageRequest;

readonly class UsageEventDTO
{
    public function __construct(
        public int $merchantId,
        public int $customerId,
        public string $idempotencyKey,
        public int $units,
        public string $eventDate,
    ) {}

    public static function fromRequest(RecordUsageRequest $request): self
    {
        $customer = $request->user()->customer;
        return new self(
            merchantId: $customer->merchant_id,
            customerId: $customer->id,
            idempotencyKey: $request->string('idempotency_key')->toString(),
            units: $request->integer('units'),
            eventDate: $request->input('event_date', now()->toDateString()),
        );
    }
}