<?php

namespace App\Actions\Usage;

use App\DTOs\UsageEventDTO;
use App\Models\UsageEvent;
use Illuminate\Database\QueryException;

class RecordUsageAction
{
    /**
     * @return array{event: UsageEvent, wasRecentlyCreated: bool}
     */
    public function execute(UsageEventDTO $dto): array
    {
        try {
            $event = UsageEvent::create([
                'merchant_id'      => $dto->merchantId,
                'customer_id'      => $dto->customerId,
                'idempotency_key'  => $dto->idempotencyKey,
                'units'            => $dto->units,
                'event_date'       => $dto->eventDate,
            ]);

            return ['event' => $event, 'wasRecentlyCreated' => true];

        } catch (QueryException $e) {
            if ((int) $e->getCode() === 23000 || str_contains($e->getMessage(), '1062')) {
                $existing = UsageEvent::where('idempotency_key', $dto->idempotencyKey)->firstOrFail();

                return ['event' => $existing, 'wasRecentlyCreated' => false];
            }

            throw $e;
        }
    }
}