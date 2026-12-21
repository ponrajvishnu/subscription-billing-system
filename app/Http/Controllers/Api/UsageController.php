<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\RecordUsageRequest;
use App\Http\Resources\Api\UsageEventResource;
use App\Services\UsageService;

class UsageController extends Controller
{
    public function __construct(private UsageService $service)
    {
    }

    public function store(RecordUsageRequest $request)
    {
        $result = $this->service->record($request->validated());

        return (new UsageEventResource($result['event']))
            ->additional([
                'success' => true,
                'duplicate' => ! $result['created'],
            ])
            ->response()
            ->setStatusCode($result['created'] ? 201 : 200);
    }
}
