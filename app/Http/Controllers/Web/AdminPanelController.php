<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Plan;
use Illuminate\Http\Request;

class AdminPanelController extends Controller
{
    public function plans(Request $request)
    {
        abort_unless($request->user()->isSuperAdmin(), 403, 'Super admin access only.');

        return view('panel.admin.plans', [
            'plans' => Plan::with('merchant')->latest()->get(),
        ]);
    }
}