<?php

namespace Tests\Feature\Billing;

use App\Models\Customer;
use App\Models\DailyUsageSummary;
use App\Models\Invoice;
use App\Models\Merchant;
use App\Models\Plan;
use App\Models\Subscription;
use App\Models\SubscriptionPeriodUsageSummary;
use App\Services\Billing\InvoiceBuilder;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class InvoiceBuilderTest extends TestCase
{
    use DatabaseTransactions;

    public function test_invoice_with_zero_usage_has_no_overage()
    {
        [$subscription] = $this->fixture(
            '2026-09-01',
            '2026-10-01',
            [['plan' => 'Basic', 'start' => '2026-09-01', 'end' => null, 'base' => '100.00', 'included' => 100, 'rate' => '1.00']]
        );

        $result = app(InvoiceBuilder::class)->build($subscription);

        $this->assertTrue($result['created']);
        $this->assertSame('100.00', $result['invoice']->total);
        $this->assertSame(0, (int) $result['invoice']->items->where('item_type', 'overage')->sum('units'));
    }

    public function test_invoice_below_allowance_has_base_charge_only()
    {
        [$subscription] = $this->fixture(
            '2026-09-01',
            '2026-10-01',
            [['plan' => 'Basic', 'start' => '2026-09-01', 'end' => null, 'base' => '100.00', 'included' => 100, 'rate' => '1.00']]
        );

        $this->summary($subscription, '2026-09-10', 100);
        $result = app(InvoiceBuilder::class)->build($subscription);

        $this->assertTrue($result['created']);
        $this->assertSame('100.00', $result['invoice']->total);
        $this->assertSame(0, (int) $result['invoice']->items->where('item_type', 'overage')->sum('units'));
    }

    public function test_invoice_exceeding_allowance_calculates_overage()
    {
        [$subscription] = $this->fixture(
            '2026-09-01',
            '2026-10-01',
            [['plan' => 'Basic', 'start' => '2026-09-01', 'end' => null, 'base' => '100.00', 'included' => 100, 'rate' => '0.50']]
        );

        $this->summary($subscription, '2026-09-10', 125);
        $result = app(InvoiceBuilder::class)->build($subscription);

        $overage = $result['invoice']->items->firstWhere('item_type', 'overage');
        $this->assertSame(25, (int) $overage->units);
        $this->assertSame('12.50', $overage->amount);
        $this->assertSame('112.50', $result['invoice']->total);
    }

    public function test_mid_cycle_plan_changes_create_segment_charges()
    {
        [$subscription] = $this->fixture(
            '2026-09-01',
            '2026-10-01',
            [
                ['plan' => 'Basic', 'start' => '2026-09-01', 'end' => '2026-09-16', 'base' => '100.00', 'included' => 100, 'rate' => '1.00'],
                ['plan' => 'Pro', 'start' => '2026-09-16', 'end' => null, 'base' => '300.00', 'included' => 500, 'rate' => '0.50'],
            ]
        );

        $this->summary($subscription, '2026-09-10', 125);
        $this->summary($subscription, '2026-09-20', 600);
        $result = app(InvoiceBuilder::class)->build($subscription);

        $this->assertCount(4, $result['invoice']->items);
        $this->assertSame(2, $result['invoice']->items->where('item_type', 'base')->count());
        $this->assertSame(2, $result['invoice']->items->where('item_type', 'overage')->count());
    }

    public function test_duplicate_invoice_generation_returns_existing_invoice()
    {
        [$subscription] = $this->fixture(
            '2026-09-01',
            '2026-10-01',
            [['plan' => 'Basic', 'start' => '2026-09-01', 'end' => null, 'base' => '100.00', 'included' => 100, 'rate' => '1.00']]
        );

        $first = app(InvoiceBuilder::class)->build($subscription);
        $second = app(InvoiceBuilder::class)->build($subscription);

        $this->assertTrue($first['created']);
        $this->assertFalse($second['created']);
        $this->assertSame($first['invoice']->id, $second['invoice']->id);
        $this->assertSame(1, Invoice::where('subscription_id', $subscription->id)->count());
    }

    private function fixture(string $periodStart, string $periodEnd, array $periodDefinitions): array
    {
        $merchant = Merchant::create(['name' => 'Billing Merchant']);
        $customer = Customer::create([
            'merchant_id' => $merchant->id,
            'name' => 'Billing Customer',
            'email' => 'billing-' . uniqid() . '@example.com',
        ]);

        $firstPlan = null;
        $plans = [];
        foreach ($periodDefinitions as $definition) {
            $plan = Plan::create([
                'merchant_id' => $merchant->id,
                'name' => $definition['plan'],
                'base_price' => $definition['base'],
                'billing_cycle' => 'monthly',
                'included_units' => $definition['included'],
                'overage_rate' => $definition['rate'],
            ]);
            $plans[] = $plan;
            $firstPlan ??= $plan;
        }

        $subscription = Subscription::create([
            'merchant_id' => $merchant->id,
            'customer_id' => $customer->id,
            'plan_id' => $firstPlan->id,
            'starts_at' => $periodStart . ' 00:00:00',
            'ends_at' => null,
            'status' => 'active',
            'billing_period_start' => $periodStart,
            'billing_period_end' => $periodEnd,
        ]);

        foreach ($periodDefinitions as $index => $definition) {
            $subscription->periods()->create([
                'merchant_id' => $merchant->id,
                'plan_id' => $plans[$index]->id,
                'starts_at' => $definition['start'] . ' 00:00:00',
                'ends_at' => $definition['end'] ? $definition['end'] . ' 00:00:00' : null,
                'base_price' => $definition['base'],
                'included_units' => $definition['included'],
                'overage_rate' => $definition['rate'],
            ]);
        }

        return [$subscription];
    }

    private function summary(Subscription $subscription, string $date, int $units): void
    {
        DailyUsageSummary::create([
            'merchant_id' => $subscription->merchant_id,
            'customer_id' => $subscription->customer_id,
            'usage_date' => $date,
            'units' => $units,
        ]);

        $period = $subscription->periods()->get()->first(function ($period) use ($date) {
            $startsAt = $period->starts_at->toDateString();
            $endsAt = $period->ends_at ? $period->ends_at->toDateString() : '9999-12-31';

            return $date >= $startsAt && $date < $endsAt;
        });

        if ($period) {
            SubscriptionPeriodUsageSummary::create([
                'merchant_id' => $subscription->merchant_id,
                'customer_id' => $subscription->customer_id,
                'subscription_period_id' => $period->id,
                'usage_date' => $date,
                'units' => $units,
            ]);
        }
    }
}
