<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\StoreMerchantRequest;
use App\Http\Resources\Api\MerchantResource;
use App\Services\MerchantService;

class MerchantController extends Controller
{
    public function __construct(private MerchantService $service)
    {
    }

    public function store(StoreMerchantRequest $request)
    {
        $merchant = $this->service->create($request->validated());

        return (new MerchantResource($merchant))
            ->additional(['success' => true])
            ->response()
            ->setStatusCode(201);
    }

    public function show(int $merchant)
    {
        return (new MerchantResource($this->service->find($merchant)))
            ->additional(['success' => true]);
    }
}
