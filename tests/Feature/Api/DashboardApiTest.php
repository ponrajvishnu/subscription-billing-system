<?php

namespace Tests\Feature\Api;

use App\Models\Customer;
use App\Models\DailyUsageSummary;
use App\Models\Merchant;
use App\Models\Plan;
use App\Models\Subscription;
use App\Models\User;
use Carbon\Carbon;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class DashboardApiTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow('2026-12-15 12:00:00');
        CarbonImmutable::setTestNow('2026-12-15 12:00:00');
        $this->user = User::factory()->create();
        Sanctum::actingAs($this->user);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        CarbonImmutable::setTestNow();
        parent::tearDown();
    }

    public function test_dashboard_sorts_top_customers_and_calculates_churn()
    {
        $merchant = Merchant::create(['name' => 'Dashboard Merchant', 'user_id' => $this->user->id]);
        $plan = Plan::create([
            'merchant_id' => $merchant->id,
            'name' => 'Dashboard Plan',
            'base_price' => '100.00',
            'billing_cycle' => 'monthly',
            'included_units' => 100,
            'overage_rate' => '1.000000',
        ]);
        $a = Customer::create(['merchant_id' => $merchant->id, 'name' => 'Alpha', 'email' => 'alpha-dashboard-' . uniqid() . '@example.com']);
        $b = Customer::create(['merchant_id' => $merchant->id, 'name' => 'Beta', 'email' => 'beta-dashboard-' . uniqid() . '@example.com']);
        $c = Customer::create(['merchant_id' => $merchant->id, 'name' => 'Gamma', 'email' => 'gamma-dashboard-' . uniqid() . '@example.com']);

        foreach ([$a, $b, $c] as $customer) {
            Subscription::create([
                'merchant_id' => $merchant->id,
                'customer_id' => $customer->id,
                'plan_id' => $plan->id,
                'starts_at' => '2026-12-01 00:00:00',
                'ends_at' => null,
                'status' => 'active',
                'billing_period_start' => '2026-12-01',
                'billing_period_end' => '2027-01-01',
            ]);
        }

        $this->summary($merchant->id, $a->id, '2026-12-10', 300);
        $this->summary($merchant->id, $b->id, '2026-12-10', 200);
        $this->summary($merchant->id, $c->id, '2026-12-10', 100);
        $this->summary($merchant->id, $a->id, '2026-11-10', 100);
        $this->summary($merchant->id, $b->id, '2026-11-10', 500);

        $response = $this->getJson("/api/merchants/{$merchant->id}/dashboard")
            ->assertOk()
            ->assertJsonPath('success', true);

        $top = $response->json('data.top_customers_this_month');
        $this->assertSame([$a->id, $b->id, $c->id], array_column($top, 'customer_id'));

        $churn = $response->json('data.churn_risk');
        $this->assertContains($b->id, array_column($churn, 'customer_id'));
    }

    public function test_projected_overage_is_calculated_from_daily_average()
    {
        $merchant = Merchant::create(['name' => 'Projection Merchant', 'user_id' => $this->user->id]);
        $plan = Plan::create([
            'merchant_id' => $merchant->id,
            'name' => 'Projection Plan',
            'base_price' => '100.00',
            'billing_cycle' => 'monthly',
            'included_units' => 100,
            'overage_rate' => '2.000000',
        ]);
        $customer = Customer::create([
            'merchant_id' => $merchant->id,
            'name' => 'Projection Customer',
            'email' => 'projection-' . uniqid() . '@example.com',
        ]);
        Subscription::create([
            'merchant_id' => $merchant->id,
            'customer_id' => $customer->id,
            'plan_id' => $plan->id,
            'starts_at' => '2026-12-01 00:00:00',
            'ends_at' => null,
            'status' => 'active',
            'billing_period_start' => '2026-12-01',
            'billing_period_end' => '2027-01-01',
        ]);

        $this->summary($merchant->id, $customer->id, '2026-12-10', 300);

        $this->getJson("/api/merchants/{$merchant->id}/dashboard")
            ->assertOk()
            ->assertJsonStructure(['success', 'data' => ['projected_overage_revenue']])
            ->assertJsonPath('data.projected_overage_revenue', '1040.00');
    }

    public function test_authenticated_user_cannot_access_another_merchants_dashboard()
    {
        $otherUser = User::factory()->create();
        $merchant = Merchant::create(['name' => 'Other Merchant', 'user_id' => $otherUser->id]);

        $this->getJson("/api/merchants/{$merchant->id}/dashboard")
            ->assertForbidden();
    }

    private function summary(int $merchantId, int $customerId, string $date, int $units): void
    {
        DailyUsageSummary::create([
            'merchant_id' => $merchantId,
            'customer_id' => $customerId,
            'usage_date' => $date,
            'units' => $units,
        ]);
    }
}
