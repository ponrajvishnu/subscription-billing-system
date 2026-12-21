<?php

namespace App\Http\Resources\Api;

use Illuminate\Http\Resources\Json\JsonResource;

class SubscriptionResource extends JsonResource
{
    public function toArray($request)
    {
        return [
            'id' => $this->id,
            'merchant_id' => $this->merchant_id,
            'customer_id' => $this->customer_id,
            'plan_id' => $this->plan_id,
            'starts_at' => $this->starts_at,
            'ends_at' => $this->ends_at,
            'status' => $this->status,
            'billing_period_start' => $this->billing_period_start,
            'billing_period_end' => $this->billing_period_end,
            'periods' => $this->whenLoaded('periods', function () {
                return $this->periods->map(function ($period) {
                    return [
                        'id' => $period->id,
                        'plan_id' => $period->plan_id,
                        'starts_at' => $period->starts_at,
                        'ends_at' => $period->ends_at,
                        'base_price' => $period->base_price,
                        'included_units' => $period->included_units,
                        'overage_rate' => $period->overage_rate,
                    ];
                });
            }),
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
}
