<?php

namespace App\Http\Resources\Api;

use Illuminate\Http\Resources\Json\JsonResource;

class UsageEventResource extends JsonResource
{
    public function toArray($request)
    {
        return [
            'id' => $this->id,
            'merchant_id' => $this->merchant_id,
            'customer_id' => $this->customer_id,
            'subscription_id' => $this->subscription_id,
            'subscription_period_id' => $this->subscription_period_id,
            'idempotency_key' => $this->event_key,
            'quantity' => $this->units,
            'occurred_at' => $this->recorded_at,
            'usage_date' => $this->usage_date,
        ];
    }
}
