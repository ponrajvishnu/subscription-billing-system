<?php

namespace Tests\Feature\Api;

use App\Models\Merchant;
use App\Models\User;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class DashboardAuthorizationTest extends TestCase
{
    public function test_dashboard_requires_authentication()
    {
        $user = User::factory()->create();
        $merchant = Merchant::create(['name' => 'Protected Merchant', 'user_id' => $user->id]);

        $this->getJson("/api/merchants/{$merchant->id}/dashboard")
            ->assertUnauthorized();
    }

    public function test_dashboard_allows_merchant_owner()
    {
        $user = User::factory()->create();
        $merchant = Merchant::create(['name' => 'Owned Merchant', 'user_id' => $user->id]);
        Sanctum::actingAs($user);

        $this->getJson("/api/merchants/{$merchant->id}/dashboard")
            ->assertOk();
    }
}
