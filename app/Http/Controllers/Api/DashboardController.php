<?php

namespace App\Http\Controllers\Api;

use App\Actions\Dashboard\GetMerchantDashboardAction;
use App\Http\Controllers\Controller;
use App\Models\Merchant;

class DashboardController extends Controller
{
    public function __construct(
        private readonly GetMerchantDashboardAction $action,
    ) {}
    public function show(Merchant $merchant)
    {
        $this->authorize('view', $merchant);
        return response()->json($this->action->execute($merchant));
    }
}