<?php

namespace Tests\Feature\Api;

use App\Models\Merchant;
use App\Services\PlanService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\RateLimiter;
use Tests\TestCase;

class PlanCacheTest extends TestCase
{
    use DatabaseTransactions;

    public function test_plan_lookup_is_cached_and_invalidated_on_update()
    {
        $merchant = Merchant::create(['name' => 'Cache Merchant']);
        $plan = $merchant->plans()->create([
            'name' => 'Original',
            'base_price' => '100.00',
            'billing_cycle' => 'monthly',
            'included_units' => 100,
            'overage_rate' => '1.000000',
        ]);

        $service = app(PlanService::class);
        $cached = $service->find($merchant, $plan->id);
        $this->assertSame('Original', $cached->name);
        $this->assertTrue(Cache::has("billing:merchant:{$merchant->id}:plan:{$plan->id}"));

        $plan->update(['name' => 'Updated']);

        $this->assertFalse(Cache::has("billing:merchant:{$merchant->id}:plan:{$plan->id}"));
        $this->assertSame('Updated', $service->find($merchant, $plan->id)->name);
    }

    public function test_usage_rate_limit_is_configurable_and_returns_429()
    {
        config()->set('billing.usage_rate_limit_per_minute', 2);
        $key = 'api-key:' . 'phase-8-limit-test';
        RateLimiter::clear($key);

        $headers = ['X-API-Key' => 'phase-8-limit-test'];

        $this->postJson('/api/usage', [], $headers)->assertStatus(422);
        $this->postJson('/api/usage', [], $headers)->assertStatus(422);
        $this->postJson('/api/usage', [], $headers)->assertStatus(429);

        RateLimiter::clear($key);
    }
}
