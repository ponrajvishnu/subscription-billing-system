<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\StorePlanRequest;
use App\Http\Resources\Api\PlanResource;
use App\Models\Merchant;
use App\Services\PlanService;

class PlanController extends Controller
{
    public function __construct(private PlanService $service)
    {
    }

    public function index(Merchant $merchant)
    {
        return PlanResource::collection($this->service->list($merchant))
            ->additional(['success' => true]);
    }

    public function store(StorePlanRequest $request, Merchant $merchant)
    {
        $plan = $this->service->create($merchant, $request->validated());

        return (new PlanResource($plan))
            ->additional(['success' => true])
            ->response()
            ->setStatusCode(201);
    }

    public function show(Merchant $merchant, int $plan)
    {
        return (new PlanResource($this->service->find($merchant, $plan)))
            ->additional(['success' => true]);
    }
}
