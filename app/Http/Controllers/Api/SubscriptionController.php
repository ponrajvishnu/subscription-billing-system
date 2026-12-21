<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\ChangeSubscriptionPlanRequest;
use App\Http\Requests\Api\StoreSubscriptionRequest;
use App\Http\Resources\Api\SubscriptionResource;
use App\Models\Customer;
use App\Models\Merchant;
use App\Services\SubscriptionService;

class SubscriptionController extends Controller
{
    public function __construct(private SubscriptionService $service)
    {
    }

    public function store(StoreSubscriptionRequest $request, Merchant $merchant, Customer $customer)
    {
        $subscription = $this->service->create(
            $merchant,
            $customer,
            $request->validated()
        );

        return (new SubscriptionResource($subscription))
            ->additional(['success' => true])
            ->response()
            ->setStatusCode(201);
    }

    public function show(Merchant $merchant, Customer $customer, int $subscription)
    {
        return (new SubscriptionResource(
            $this->service->find($merchant, $customer, $subscription)
        ))->additional(['success' => true]);
    }

    public function changePlan(
        ChangeSubscriptionPlanRequest $request,
        Merchant $merchant,
        Customer $customer,
        int $subscription
    ) {
        $subscription = $this->service->changePlan(
            $merchant,
            $customer,
            $subscription,
            $request->validated()
        );

        return (new SubscriptionResource($subscription))
            ->additional(['success' => true]);
    }
}
