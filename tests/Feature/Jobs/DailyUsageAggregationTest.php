<?php

namespace Tests\Feature\Jobs;

use App\Jobs\AggregateDailyUsageJob;
use App\Models\Customer;
use App\Models\DailyUsageSummary;
use App\Models\Merchant;
use App\Models\Plan;
use App\Models\Subscription;
use App\Models\SubscriptionPeriodUsageSummary;
use App\Models\UsageEvent;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class DailyUsageAggregationTest extends TestCase
{
    use DatabaseTransactions;

    public function test_repeated_aggregation_is_idempotent()
    {
        [$merchant, $customer, $subscription, $period] = $this->createFixture();

        foreach ([10, 25, 15] as $units) {
            UsageEvent::create([
                'merchant_id' => $merchant->id,
                'customer_id' => $customer->id,
                'subscription_id' => $subscription->id,
                'subscription_period_id' => $period->id,
                'event_key' => 'aggregate-' . uniqid(),
                'usage_date' => '2026-09-10',
                'units' => $units,
                'recorded_at' => '2026-09-10 12:00:00',
            ]);
        }

        $job = new AggregateDailyUsageJob($merchant->id, $customer->id, '2026-09-10');

        $job->handle(app(\App\Services\DailyUsageAggregationService::class));
        $job->handle(app(\App\Services\DailyUsageAggregationService::class));

        $this->assertSame(1, DailyUsageSummary::where([
            'merchant_id' => $merchant->id,
            'customer_id' => $customer->id,
            'usage_date' => '2026-09-10',
        ])->count());

        $this->assertSame(50, (int) DailyUsageSummary::where([
            'merchant_id' => $merchant->id,
            'customer_id' => $customer->id,
            'usage_date' => '2026-09-10',
        ])->value('units'));
    }

    public function test_reaggregation_removes_stale_period_usage_after_event_deletion()
    {
        [$merchant, $customer, $subscription, $period] = $this->createFixture();
        $event = UsageEvent::create([
            'merchant_id' => $merchant->id,
            'customer_id' => $customer->id,
            'subscription_id' => $subscription->id,
            'subscription_period_id' => $period->id,
            'event_key' => 'aggregate-delete-' . uniqid(),
            'usage_date' => '2026-09-10',
            'units' => 50,
            'recorded_at' => '2026-09-10 12:00:00',
        ]);

        $job = new AggregateDailyUsageJob($merchant->id, $customer->id, '2026-09-10');
        $job->handle(app(\App\Services\DailyUsageAggregationService::class));

        $event->delete();
        $job->handle(app(\App\Services\DailyUsageAggregationService::class));

        $this->assertSame(0, (int) DailyUsageSummary::where([
            'merchant_id' => $merchant->id,
            'customer_id' => $customer->id,
            'usage_date' => '2026-09-10',
        ])->value('units'));
        $this->assertSame(0, SubscriptionPeriodUsageSummary::query()
            ->where('merchant_id', $merchant->id)
            ->where('customer_id', $customer->id)
            ->whereDate('usage_date', '2026-09-10')
            ->count());
    }

    public function test_daily_dispatch_deduplicates_customer_across_chunk_boundaries()
    {
        [$merchant, $customer, $subscription, $period] = $this->createFixture();
        $rows = [];

        for ($index = 0; $index < 1001; $index++) {
            $rows[] = [
                'merchant_id' => $merchant->id,
                'customer_id' => $customer->id,
                'subscription_id' => $subscription->id,
                'subscription_period_id' => $period->id,
                'event_key' => 'chunk-' . $index . '-' . uniqid(),
                'usage_date' => '2026-09-10',
                'units' => 1,
                'recorded_at' => '2026-09-10 12:00:00',
                'created_at' => now(),
                'updated_at' => now(),
            ];
        }

        foreach (array_chunk($rows, 500) as $chunk) {
            DB::table('usage_events')->insert($chunk);
        }

        Queue::fake();
        Artisan::call('usage:aggregate-daily', ['date' => '2026-09-10']);

        Queue::assertPushed(AggregateDailyUsageJob::class, 1);
    }

    private function createFixture(): array
    {
        $merchant = Merchant::create(['name' => 'Aggregation Merchant']);
        $plan = Plan::create([
            'merchant_id' => $merchant->id,
            'name' => 'Aggregation Plan',
            'base_price' => '100.00',
            'billing_cycle' => 'monthly',
            'included_units' => 1000,
            'overage_rate' => '0.100000',
        ]);
        $customer = Customer::create([
            'merchant_id' => $merchant->id,
            'name' => 'Aggregation Customer',
            'email' => 'aggregation-' . uniqid() . '@example.com',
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
        $period = $subscription->periods()->create([
            'merchant_id' => $merchant->id,
            'plan_id' => $plan->id,
            'starts_at' => '2026-09-01 00:00:00',
            'ends_at' => null,
            'base_price' => $plan->base_price,
            'included_units' => $plan->included_units,
            'overage_rate' => $plan->overage_rate,
        ]);

        return [$merchant, $customer, $subscription, $period];
    }
}
