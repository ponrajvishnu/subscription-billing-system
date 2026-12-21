<?php

namespace Tests\Feature\Api;

use App\Models\Customer;
use App\Models\Merchant;
use App\Models\Plan;
use App\Models\Subscription;
use App\Models\UsageEvent;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class UsageApiTest extends TestCase
{
    use DatabaseTransactions;

    public function test_valid_usage_event_is_recorded()
    {
        [$merchant, $customer, $subscription] = $this->createActiveFixture();

        $this->postJson('/api/usage', [
            'merchant_id' => $merchant->id,
            'customer_id' => $customer->id,
            'idempotency_key' => 'usage-valid-1',
            'quantity' => 250,
            'occurred_at' => '2026-09-10 12:00:00',
        ])
            ->assertCreated()
            ->assertJsonPath('success', true)
            ->assertJsonPath('duplicate', false)
            ->assertJsonPath('data.idempotency_key', 'usage-valid-1')
            ->assertJsonPath('data.quantity', 250);

        $this->assertDatabaseHas('usage_events', [
            'merchant_id' => $merchant->id,
            'customer_id' => $customer->id,
            'subscription_id' => $subscription->id,
            'event_key' => 'usage-valid-1',
            'units' => 250,
        ]);
        $this->assertDatabaseHas('period_usage_summaries', [
            'merchant_id' => $merchant->id,
            'customer_id' => $customer->id,
            'usage_date' => '2026-09-10',
            'units' => 250,
        ]);
    }

    public function test_retry_with_same_idempotency_key_returns_existing_result()
    {
        [$merchant, $customer] = $this->createActiveFixture();
        $payload = [
            'merchant_id' => $merchant->id,
            'customer_id' => $customer->id,
            'idempotency_key' => 'usage-retry-1',
            'quantity' => 125,
            'occurred_at' => '2026-09-11 10:00:00',
        ];

        $this->postJson('/api/usage', $payload)->assertCreated();
        $this->postJson('/api/usage', $payload)
            ->assertOk()
            ->assertJsonPath('duplicate', true)
            ->assertJsonPath('data.idempotency_key', 'usage-retry-1');

        $this->assertSame(1, UsageEvent::where('merchant_id', $merchant->id)
            ->where('event_key', 'usage-retry-1')
            ->count());
    }

    public function test_concurrent_style_duplicate_requests_cannot_create_two_records()
    {
        [$merchant, $customer] = $this->createActiveFixture();
        $payload = [
            'merchant_id' => $merchant->id,
            'customer_id' => $customer->id,
            'idempotency_key' => 'usage-concurrent-1',
            'quantity' => 300,
            'occurred_at' => '2026-09-12 09:30:00',
        ];

        $responses = [
            $this->postJson('/api/usage', $payload),
            $this->postJson('/api/usage', $payload),
        ];

        $this->assertContains($responses[0]->status(), [200, 201]);
        $this->assertContains($responses[1]->status(), [200, 201]);
        $this->assertSame(1, UsageEvent::where('merchant_id', $merchant->id)
            ->where('event_key', 'usage-concurrent-1')
            ->count());
    }

    public function test_database_unique_constraint_prevents_duplicate_event_key()
    {
        [$merchant, $customer, $subscription] = $this->createActiveFixture();

        $attributes = [
            'merchant_id' => $merchant->id,
            'customer_id' => $customer->id,
            'subscription_id' => $subscription->id,
            'subscription_period_id' => $subscription->periods()->firstOrFail()->id,
            'event_key' => 'usage-db-unique-1',
            'usage_date' => '2026-09-13',
            'units' => 10,
            'recorded_at' => '2026-09-13 10:00:00',
        ];

        UsageEvent::create($attributes);

        $this->expectException(\Illuminate\Database\QueryException::class);
        UsageEvent::create($attributes);
    }

    public function test_customer_must_belong_to_merchant()
    {
        [$merchant, $customer] = $this->createActiveFixture();
        $otherMerchant = Merchant::create(['name' => 'Other Merchant']);

        $this->postJson('/api/usage', [
            'merchant_id' => $otherMerchant->id,
            'customer_id' => $customer->id,
            'idempotency_key' => 'usage-cross-merchant',
            'quantity' => 10,
            'occurred_at' => '2026-09-10 12:00:00',
        ])->assertNotFound();

        $this->assertNotNull(Merchant::find($merchant->id));
    }

    public function test_invalid_customer_is_not_found()
    {
        $merchant = Merchant::create(['name' => 'Invalid Customer Merchant']);

        $this->postJson('/api/usage', [
            'merchant_id' => $merchant->id,
            'customer_id' => 999999,
            'idempotency_key' => 'usage-invalid-customer',
            'quantity' => 10,
            'occurred_at' => '2026-09-10 12:00:00',
        ])->assertNotFound();
    }

    public function test_customer_without_active_subscription_is_rejected()
    {
        $merchant = Merchant::create(['name' => 'No Subscription Merchant']);
        $customer = $merchant->customers()->create([
            'name' => 'No Subscription',
            'email' => 'no-subscription@example.com',
        ]);

        $this->postJson('/api/usage', [
            'merchant_id' => $merchant->id,
            'customer_id' => $customer->id,
            'idempotency_key' => 'usage-no-subscription',
            'quantity' => 10,
            'occurred_at' => '2026-09-10 12:00:00',
        ])
            ->assertStatus(422)
            ->assertJsonPath('success', false);
    }

    public function test_malformed_usage_request_is_rejected()
    {
        $this->postJson('/api/usage', [
            'merchant_id' => 1,
            'customer_id' => 1,
            'idempotency_key' => '',
            'quantity' => 0,
            'occurred_at' => 'not-a-date',
        ])
            ->assertStatus(422)
            ->assertJsonStructure(['success', 'message', 'errors']);
    }

    private function createActiveFixture(): array
    {
        $merchant = Merchant::create(['name' => 'Usage Merchant']);
        $plan = Plan::create([
            'merchant_id' => $merchant->id,
            'name' => 'Usage Plan',
            'base_price' => '100.00',
            'billing_cycle' => 'monthly',
            'included_units' => 1000,
            'overage_rate' => '0.100000',
        ]);
        $customer = Customer::create([
            'merchant_id' => $merchant->id,
            'name' => 'Usage Customer',
            'email' => 'usage-' . uniqid() . '@example.com',
        ]);
        $subscription = Subscription::create([
            'merchant_id' => $merchant->id,
            'customer_id' => $customer->id,
            'plan_id' => $plan->id,
            'starts_at' => '2026-09-01 00:00:00',
            'ends_at' => null,
            'status' => 'active',
            'billing_period_start' => '2026-09-01',
            'billing_period_end' => '2026-09-30',
        ]);
        $subscription->periods()->create([
            'merchant_id' => $merchant->id,
            'plan_id' => $plan->id,
            'starts_at' => '2026-09-01 00:00:00',
            'ends_at' => null,
            'base_price' => $plan->base_price,
            'included_units' => $plan->included_units,
            'overage_rate' => $plan->overage_rate,
        ]);

        return [$merchant, $customer, $subscription];
    }
}
