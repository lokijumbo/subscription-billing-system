<?php

namespace App\Http\Controllers\Api;

use App\Actions\Usage\RecordUsageAction;
use App\DTOs\UsageEventDTO;
use App\Http\Controllers\Controller;
use App\Http\Requests\RecordUsageRequest;

class UsageController extends Controller
{
    public function __construct(
        private readonly RecordUsageAction $action,
    ) {}
    public function store(RecordUsageRequest $request)
    {
        $dto = UsageEventDTO::fromRequest($request);
        $result = $this->action->execute($dto);
        return response()->json(
            data: [
                'id'               => $result['event']->id,
                'idempotency_key'  => $result['event']->idempotency_key,
                'units'            => $result['event']->units,
                'event_date'       => $result['event']->event_date->toDateString(),
                'replayed'         => ! $result['wasRecentlyCreated'],
            ],
            status: $result['wasRecentlyCreated'] ? 201 : 200,
        );
    }
}