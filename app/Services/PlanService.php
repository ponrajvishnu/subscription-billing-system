<?php

namespace App\Services;

use App\Models\Merchant;
use App\Models\Plan;
use Illuminate\Database\Eloquent\Collection;

class PlanService
{
    public function create(Merchant $merchant, array $data): Plan
    {
        return $merchant->plans()->create($data);
    }

    public function list(Merchant $merchant): Collection
    {
        return $merchant->plans()->orderBy('id')->get();
    }

    public function find(Merchant $merchant, int $planId): Plan
    {
        return $merchant->plans()->whereKey($planId)->firstOrFail();
    }
}
