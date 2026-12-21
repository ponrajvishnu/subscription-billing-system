<?php

namespace App\Services;

use App\Models\Merchant;
use App\Models\Plan;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Cache;

class PlanService
{
    private function merchantPlansKey(int $merchantId): string
    {
        return "billing:merchant:{$merchantId}:plans";
    }

    private function planKey(int $merchantId, int $planId): string
    {
        return "billing:merchant:{$merchantId}:plan:{$planId}";
    }

    public function create(Merchant $merchant, array $data): Plan
    {
        $plan = $merchant->plans()->create($data);
        $this->forgetMerchant($merchant->id);

        return $plan;
    }

    public function list(Merchant $merchant): Collection
    {
        return Cache::remember(
            $this->merchantPlansKey($merchant->id),
            config('billing.plan_cache_ttl'),
            fn () => $merchant->plans()->orderBy('id')->get()
        );
    }

    public function find(Merchant $merchant, int $planId): Plan
    {
        return Cache::remember(
            $this->planKey($merchant->id, $planId),
            config('billing.plan_cache_ttl'),
            fn () => $merchant->plans()->whereKey($planId)->firstOrFail()
        );
    }

    public function forgetMerchant(int $merchantId): void
    {
        Cache::forget($this->merchantPlansKey($merchantId));
    }

    public function forgetPlan(int $merchantId, int $planId): void
    {
        Cache::forget($this->planKey($merchantId, $planId));
        $this->forgetMerchant($merchantId);
    }
}
