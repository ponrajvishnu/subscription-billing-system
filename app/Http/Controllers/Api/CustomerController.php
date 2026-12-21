<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\StoreCustomerRequest;
use App\Http\Resources\Api\CustomerResource;
use App\Models\Merchant;
use App\Services\CustomerService;

class CustomerController extends Controller
{
    public function __construct(private CustomerService $service)
    {
    }

    public function index(Merchant $merchant)
    {
        return CustomerResource::collection($this->service->list($merchant))
            ->additional(['success' => true]);
    }

    public function store(StoreCustomerRequest $request, Merchant $merchant)
    {
        $customer = $this->service->create($merchant, $request->validated());

        return (new CustomerResource($customer))
            ->additional(['success' => true])
            ->response()
            ->setStatusCode(201);
    }
}
