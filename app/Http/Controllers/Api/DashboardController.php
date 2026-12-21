<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Merchant;
use App\Services\DashboardService;

class DashboardController extends Controller
{
    public function __construct(private DashboardService $service)
    {
    }

    public function show(Merchant $merchant)
    {
        $this->authorize('view', $merchant);

        return response()->json([
            'success' => true,
            'data' => $this->service->get($merchant),
        ]);
    }
}
