<?php

namespace Tests\Feature;

use App\Models\Merchant;
use App\Models\User;
use Tests\TestCase;

class DashboardPageTest extends TestCase
{
    public function test_dashboard_page_renders_for_merchant_id()
    {
        $user = User::factory()->create();
        $merchant = Merchant::create(['name' => 'Page Merchant', 'user_id' => $user->id]);

        $this->actingAs($user)
            ->get("/dashboard/{$merchant->id}")
            ->assertOk()
            ->assertSee('Merchant dashboard')
            ->assertSee("/api/merchants/{$merchant->id}/dashboard", false);
    }

    public function test_dashboard_page_rejects_another_merchants_page()
    {
        $user = User::factory()->create();
        $otherUser = User::factory()->create();
        $merchant = Merchant::create(['name' => 'Private Merchant', 'user_id' => $otherUser->id]);

        $this->actingAs($user)
            ->get("/dashboard/{$merchant->id}")
            ->assertForbidden();
    }
}
