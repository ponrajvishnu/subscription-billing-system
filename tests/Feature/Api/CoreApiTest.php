<?php

namespace Tests\Feature\Api;

use App\Models\Merchant;
use App\Models\SubscriptionPlanChange;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class CoreApiTest extends TestCase
{
    use DatabaseTransactions;

    public function test_merchant_plan_customer_and_subscription_management()
    {
        $merchantResponse = $this->postJson('/api/merchants', [
            'name' => 'Acme Billing',
        ]);

        $merchantResponse->assertCreated()->assertJsonPath('success', true);
        $merchantId = $merchantResponse->json('data.id');

        $planResponse = $this->postJson("/api/merchants/{$merchantId}/plans", [
            'name' => 'Basic',
            'base_price' => '1000.00',
            'billing_cycle' => 'monthly',
            'included_units' => 10000,
            'overage_rate' => '0.100000',
        ]);

        $planResponse->assertCreated()->assertJsonPath('data.name', 'Basic');
        $basicPlanId = $planResponse->json('data.id');

        $proPlanResponse = $this->postJson("/api/merchants/{$merchantId}/plans", [
            'name' => 'Pro',
            'base_price' => '3000.00',
            'billing_cycle' => 'monthly',
            'included_units' => 50000,
            'overage_rate' => '0.080000',
        ]);

        $proPlanId = $proPlanResponse->json('data.id');

        $customerResponse = $this->postJson("/api/merchants/{$merchantId}/customers", [
            'name' => 'Customer One',
            'email' => 'customer-one@example.com',
        ]);

        $customerResponse->assertCreated()->assertJsonPath('data.merchant_id', $merchantId);
        $customerId = $customerResponse->json('data.id');

        $subscriptionResponse = $this->postJson(
            "/api/merchants/{$merchantId}/customers/{$customerId}/subscriptions",
            [
                'plan_id' => $basicPlanId,
                'starts_at' => '2026-09-01 00:00:00',
                'billing_period_start' => '2026-09-01',
                'billing_period_end' => '2026-09-30',
            ]
        );

        $subscriptionResponse->assertCreated()
            ->assertJsonPath('data.plan_id', $basicPlanId)
            ->assertJsonCount(1, 'data.periods');

        $subscriptionId = $subscriptionResponse->json('data.id');

        $this->patchJson(
            "/api/merchants/{$merchantId}/customers/{$customerId}/subscriptions/{$subscriptionId}/plan",
            [
                'plan_id' => $proPlanId,
                'effective_at' => '2026-09-16 00:00:00',
            ]
        )->assertOk()
            ->assertJsonPath('data.plan_id', $proPlanId)
            ->assertJsonCount(2, 'data.periods');

        $this->getJson(
            "/api/merchants/{$merchantId}/customers/{$customerId}/subscriptions/{$subscriptionId}"
        )->assertOk()->assertJsonPath('data.plan_id', $proPlanId);
    }

    public function test_customer_email_is_unique_per_merchant()
    {
        $merchant = Merchant::create(['name' => 'Unique Merchant']);

        $this->postJson("/api/merchants/{$merchant->id}/customers", [
            'name' => 'One',
            'email' => 'unique@example.com',
        ])->assertCreated();

        $this->postJson("/api/merchants/{$merchant->id}/customers", [
            'name' => 'Two',
            'email' => 'unique@example.com',
        ])->assertStatus(422);
    }

    public function test_cross_merchant_customer_is_not_accepted()
    {
        $merchantOne = Merchant::create(['name' => 'Merchant One']);
        $merchantTwo = Merchant::create(['name' => 'Merchant Two']);
        $customer = $merchantOne->customers()->create([
            'name' => 'Foreign Customer',
            'email' => 'foreign@example.com',
        ]);

        $this->getJson("/api/merchants/{$merchantTwo->id}/customers/{$customer->id}/subscriptions/999")
            ->assertNotFound();
    }

    public function test_validation_errors_use_consistent_json()
    {
        $this->postJson('/api/merchants', [])
            ->assertStatus(422)
            ->assertJsonStructure([
                'success',
                'message',
                'errors',
            ]);
    }

    public function test_multiple_plan_changes_preserve_period_and_audit_history()
    {
        $merchant = Merchant::create(['name' => 'Plan Change Merchant']);
        $basic = $merchant->plans()->create([
            'name' => 'Basic',
            'base_price' => '100.00',
            'billing_cycle' => 'monthly',
            'included_units' => 100,
            'overage_rate' => '1.000000',
        ]);
        $pro = $merchant->plans()->create([
            'name' => 'Pro',
            'base_price' => '300.00',
            'billing_cycle' => 'monthly',
            'included_units' => 500,
            'overage_rate' => '0.500000',
        ]);
        $starter = $merchant->plans()->create([
            'name' => 'Starter',
            'base_price' => '50.00',
            'billing_cycle' => 'monthly',
            'included_units' => 50,
            'overage_rate' => '2.000000',
        ]);
        $customer = $merchant->customers()->create([
            'name' => 'Plan History',
            'email' => 'plan-history-' . uniqid() . '@example.com',
        ]);

        $subscriptionResponse = $this->postJson(
            "/api/merchants/{$merchant->id}/customers/{$customer->id}/subscriptions",
            [
                'plan_id' => $basic->id,
                'starts_at' => '2026-09-01 00:00:00',
                'billing_period_start' => '2026-09-01',
                'billing_period_end' => '2026-10-01',
            ]
        )->assertCreated();
        $subscriptionId = $subscriptionResponse->json('data.id');

        $this->patchJson(
            "/api/merchants/{$merchant->id}/customers/{$customer->id}/subscriptions/{$subscriptionId}/plan",
            ['plan_id' => $pro->id, 'effective_at' => '2026-09-16 12:00:00']
        )->assertOk();

        $this->patchJson(
            "/api/merchants/{$merchant->id}/customers/{$customer->id}/subscriptions/{$subscriptionId}/plan",
            ['plan_id' => $starter->id, 'effective_at' => '2026-09-20 12:00:00']
        )->assertOk();

        $this->assertSame(
            2,
            SubscriptionPlanChange::where('subscription_id', $subscriptionId)->count()
        );

        $this->getJson(
            "/api/merchants/{$merchant->id}/customers/{$customer->id}/subscriptions/{$subscriptionId}"
        )->assertOk()
            ->assertJsonPath('data.plan_id', $starter->id)
            ->assertJsonCount(3, 'data.periods');
    }

    public function test_plan_change_outside_billing_cycle_is_rejected()
    {
        $merchant = Merchant::create(['name' => 'Cycle Merchant']);
        $basic = $merchant->plans()->create([
            'name' => 'Basic',
            'base_price' => '100.00',
            'billing_cycle' => 'monthly',
            'included_units' => 100,
            'overage_rate' => '1.000000',
        ]);
        $pro = $merchant->plans()->create([
            'name' => 'Pro',
            'base_price' => '300.00',
            'billing_cycle' => 'monthly',
            'included_units' => 500,
            'overage_rate' => '0.500000',
        ]);
        $customer = $merchant->customers()->create([
            'name' => 'Cycle Customer',
            'email' => 'cycle-' . uniqid() . '@example.com',
        ]);
        $subscription = $this->postJson(
            "/api/merchants/{$merchant->id}/customers/{$customer->id}/subscriptions",
            [
                'plan_id' => $basic->id,
                'starts_at' => '2026-09-01 00:00:00',
                'billing_period_start' => '2026-09-01',
                'billing_period_end' => '2026-10-01',
            ]
        )->assertCreated();

        $this->patchJson(
            "/api/merchants/{$merchant->id}/customers/{$customer->id}/subscriptions/{$subscription->json('data.id')}/plan",
            ['plan_id' => $pro->id, 'effective_at' => '2026-10-01 00:00:00']
        )->assertStatus(422);
    }
}
