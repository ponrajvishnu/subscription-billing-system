<?php

namespace Database\Seeders;

use App\Models\Customer;
use App\Models\DailyUsageSummary;
use App\Models\Invoice;
use App\Models\Merchant;
use App\Models\Plan;
use App\Models\Subscription;
use App\Models\SubscriptionPeriod;
use App\Models\SubscriptionPlanChange;
use App\Models\User;
use App\Models\UsageEvent;
use App\Models\SubscriptionPeriodUsageSummary;
use App\Services\Billing\InvoiceBuilder;
use App\Services\DailyUsageAggregationService;
use App\Services\UsageService;
use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class Phase901TestDataSeeder extends Seeder
{
    public function run()
    {
        if (app()->environment('production')) {
            throw new \RuntimeException('Phase 901 test data seeding is disabled in production.');
        }

        $now = CarbonImmutable::now();
        $currentStart = $now->startOfMonth();
        $previousStart = $currentStart->subMonth();
        $nextStart = $currentStart->addMonth();
        $planChangeAt = $currentStart->addDays(14);

        $users = [];
        foreach ([
            'phase901-merchant-a@example.test' => 'Phase 901 Merchant A',
            'phase901-merchant-b@example.test' => 'Phase 901 Merchant B',
        ] as $email => $name) {
            $users[$email] = User::updateOrCreate(
                ['email' => $email],
                ['name' => $name, 'password' => Hash::make('phase901-test')]
            );
        }

        $merchantA = Merchant::updateOrCreate(
            ['name' => 'Phase 901 Merchant A'],
            ['user_id' => $users['phase901-merchant-a@example.test']->id]
        );
        $merchantB = Merchant::updateOrCreate(
            ['name' => 'Phase 901 Merchant B'],
            ['user_id' => $users['phase901-merchant-b@example.test']->id]
        );

        $plansA = $this->plans($merchantA, 'A');
        $plansB = $this->plans($merchantB, 'B');

        $currentTotals = [8000, 10000, 12000, 4000, 5000, 22000, 18000, 16000, 14000, 12000, 6000, 3000];
        $previousTotals = [8000, 10000, 12000, 10000, 10000, 22000, 18000, 16000, 14000, 12000, 6000, 3000];
        $customersA = $this->customers($merchantA, 'A', 12);

        foreach ($customersA as $index => $customer) {
            $planKeyIndex = ((($index - 1) % 3) + 3) % 3;
            $plan = $index === 0 ? $plansA['pro'] : $plansA[array_keys($plansA)[$planKeyIndex]];
            $subscription = Subscription::updateOrCreate(
                ['merchant_id' => $merchantA->id, 'customer_id' => $customer->id],
                [
                    'plan_id' => $index === 0 ? $plansA['pro']->id : $plan->id,
                    'starts_at' => $previousStart,
                    'ends_at' => null,
                    'status' => 'active',
                    'billing_period_start' => $currentStart->toDateString(),
                    'billing_period_end' => $nextStart->toDateString(),
                ]
            );

            $previousPeriod = SubscriptionPeriod::updateOrCreate(
                ['subscription_id' => $subscription->id, 'starts_at' => $previousStart->startOfDay()],
                [
                    'merchant_id' => $merchantA->id,
                    'plan_id' => $index === 0 ? $plansA['basic']->id : $plan->id,
                    'ends_at' => $currentStart,
                    'base_price' => $index === 0 ? $plansA['basic']->base_price : $plan->base_price,
                    'included_units' => $index === 0 ? $plansA['basic']->included_units : $plan->included_units,
                    'overage_rate' => $index === 0 ? $plansA['basic']->overage_rate : $plan->overage_rate,
                ]
            );

            if ($index === 0) {
                $oldPeriod = SubscriptionPeriod::updateOrCreate(
                    ['subscription_id' => $subscription->id, 'starts_at' => $currentStart->startOfDay()],
                    [
                        'merchant_id' => $merchantA->id,
                        'plan_id' => $plansA['basic']->id,
                        'ends_at' => $planChangeAt,
                        'base_price' => $plansA['basic']->base_price,
                        'included_units' => $plansA['basic']->included_units,
                        'overage_rate' => $plansA['basic']->overage_rate,
                    ]
                );
                $newPeriod = SubscriptionPeriod::updateOrCreate(
                    ['subscription_id' => $subscription->id, 'starts_at' => $planChangeAt->startOfDay()],
                    [
                        'merchant_id' => $merchantA->id,
                        'plan_id' => $plansA['pro']->id,
                        'ends_at' => $nextStart,
                        'base_price' => $plansA['pro']->base_price,
                        'included_units' => $plansA['pro']->included_units,
                        'overage_rate' => $plansA['pro']->overage_rate,
                    ]
                );
                SubscriptionPlanChange::updateOrCreate(
                    ['subscription_id' => $subscription->id, 'effective_at' => $planChangeAt],
                    [
                        'merchant_id' => $merchantA->id,
                        'previous_plan_id' => $plansA['basic']->id,
                        'new_plan_id' => $plansA['pro']->id,
                        'previous_period_id' => $oldPeriod->id,
                        'new_period_id' => $newPeriod->id,
                    ]
                );
            } else {
                SubscriptionPeriod::updateOrCreate(
                    ['subscription_id' => $subscription->id, 'starts_at' => $currentStart->startOfDay()],
                    [
                        'merchant_id' => $merchantA->id,
                        'plan_id' => $plan->id,
                        'ends_at' => $nextStart,
                        'base_price' => $plan->base_price,
                        'included_units' => $plan->included_units,
                        'overage_rate' => $plan->overage_rate,
                    ]
                );
            }

            $this->recordDistributedUsage($merchantA, $customer, $subscription, $previousStart, $currentStart, $previousTotals[$index], 'prev', $index);
            $this->recordDistributedUsage($merchantA, $customer, $subscription, $currentStart, $now->addDay()->startOfDay(), $currentTotals[$index], 'cur', $index);
        }

        $customersB = $this->customers($merchantB, 'B', 12);
        foreach ($customersB as $index => $customer) {
            $planKeyIndex = ((($index - 1) % 3) + 3) % 3;
            $plan = $plansB[array_keys($plansB)[$planKeyIndex]];
            $subscription = Subscription::updateOrCreate(
                ['merchant_id' => $merchantB->id, 'customer_id' => $customer->id],
                [
                    'plan_id' => $plan->id,
                    'starts_at' => $previousStart,
                    'ends_at' => null,
                    'status' => 'active',
                    'billing_period_start' => $currentStart->toDateString(),
                    'billing_period_end' => $nextStart->toDateString(),
                ]
            );

            SubscriptionPeriod::updateOrCreate(
                ['subscription_id' => $subscription->id, 'starts_at' => $previousStart->startOfDay()],
                [
                    'merchant_id' => $merchantB->id,
                    'plan_id' => $plan->id,
                    'ends_at' => $currentStart,
                    'base_price' => $plan->base_price,
                    'included_units' => $plan->included_units,
                    'overage_rate' => $plan->overage_rate,
                ]
            );
            SubscriptionPeriod::updateOrCreate(
                ['subscription_id' => $subscription->id, 'starts_at' => $currentStart->startOfDay()],
                [
                    'merchant_id' => $merchantB->id,
                    'plan_id' => $plan->id,
                    'ends_at' => $nextStart,
                    'base_price' => $plan->base_price,
                    'included_units' => $plan->included_units,
                    'overage_rate' => $plan->overage_rate,
                ]
            );

            $this->recordDistributedUsage($merchantB, $customer, $subscription, $previousStart, $currentStart, 8000 + ($index * 1000), 'prev', $index);
            $this->recordDistributedUsage($merchantB, $customer, $subscription, $currentStart, $now->addDay()->startOfDay(), 5000 + ($index * 1500), 'cur', $index);
        }

        $this->seedInvoiceScenarios($merchantB, $plansB, $previousStart, $currentStart);
        $this->aggregateAll($merchantA);
        $this->aggregateAll($merchantB);
        app(\App\Services\DashboardService::class)->forget($merchantA->id);
        app(\App\Services\DashboardService::class)->forget($merchantB->id);

        $this->command->info('Phase 901 test data seeded for 2 merchants.');
    }

    private function plans(Merchant $merchant, string $suffix): array
    {
        $definitions = [
            'basic' => ['Phase 901 ' . $suffix . ' Basic', '1000.00', 10000, '0.100000'],
            'growth' => ['Phase 901 ' . $suffix . ' Growth', '2500.00', 30000, '0.080000'],
            'pro' => ['Phase 901 ' . $suffix . ' Pro', '5000.00', 50000, '0.060000'],
        ];

        $plans = [];
        foreach ($definitions as $key => [$name, $base, $included, $rate]) {
            $plans[$key] = Plan::updateOrCreate(
                ['merchant_id' => $merchant->id, 'name' => $name],
                [
                    'base_price' => $base,
                    'billing_cycle' => 'monthly',
                    'included_units' => $included,
                    'overage_rate' => $rate,
                ]
            );
        }

        return $plans;
    }

    private function customers(Merchant $merchant, string $suffix, int $count): array
    {
        $customers = [];
        for ($i = 1; $i <= $count; $i++) {
            $customers[] = Customer::updateOrCreate(
                ['merchant_id' => $merchant->id, 'email' => sprintf('phase901-%s-customer-%02d@example.test', strtolower($suffix), $i)],
                ['name' => sprintf('Phase 901 %s Customer %02d', $suffix, $i)]
            );
        }

        return $customers;
    }

    private function recordDistributedUsage(
        Merchant $merchant,
        Customer $customer,
        Subscription $subscription,
        CarbonImmutable $start,
        CarbonImmutable $end,
        int $total,
        string $period,
        int $customerIndex
    ): void {
        $dates = [];
        for ($date = $start; $date->lessThan($end); $date = $date->addDay()) {
            $dates[] = $date;
        }
        if (count($dates) === 0) {
            return;
        }

        $base = intdiv($total, count($dates));
        $remainder = $total - ($base * count($dates));
        $usageService = app(UsageService::class);

        foreach ($dates as $i => $date) {
            $units = $base + ($i === count($dates) - 1 ? $remainder : 0);
            if ($units <= 0) {
                continue;
            }

            $recordedAt = $date->setTime(12, 0, 0);
            $usageService->record([
                'merchant_id' => $merchant->id,
                'customer_id' => $customer->id,
                'quantity' => $units,
                'occurred_at' => $recordedAt->toIso8601String(),
                'idempotency_key' => sprintf('phase901-%d-%d-%s-%s', $merchant->id, $customer->id, $period, $date->toDateString()),
            ]);
        }
    }

    private function seedInvoiceScenarios(Merchant $merchant, array $plans, CarbonImmutable $previousStart, CarbonImmutable $currentStart): void
    {
        $invoiceCustomers = $merchant->customers()->whereIn('email', [
            'phase901-b-customer-01@example.test',
            'phase901-b-customer-02@example.test',
            'phase901-b-customer-03@example.test',
        ])->get()->keyBy('email');

        $totals = [8000, 10000, 12000];
        foreach (array_values($invoiceCustomers->all()) as $index => $customer) {
            UsageEvent::query()
                ->where('merchant_id', $merchant->id)
                ->where('customer_id', $customer->id)
                ->delete();
            SubscriptionPeriodUsageSummary::query()
                ->where('merchant_id', $merchant->id)
                ->where('customer_id', $customer->id)
                ->delete();
            DailyUsageSummary::query()
                ->where('merchant_id', $merchant->id)
                ->where('customer_id', $customer->id)
                ->delete();

            $plan = $plans['basic'];
            $subscription = Subscription::updateOrCreate(
                ['merchant_id' => $merchant->id, 'customer_id' => $customer->id],
                [
                    'plan_id' => $plan->id,
                    'starts_at' => $previousStart,
                    'ends_at' => null,
                    'status' => 'active',
                    'billing_period_start' => $previousStart->toDateString(),
                    'billing_period_end' => $currentStart->toDateString(),
                ]
            );
            Invoice::query()
                ->where('subscription_id', $subscription->id)
                ->where('billing_period_start', $previousStart->toDateString())
                ->where('billing_period_end', $currentStart->toDateString())
                ->delete();
            SubscriptionPeriod::updateOrCreate(
                ['subscription_id' => $subscription->id, 'starts_at' => $previousStart->startOfDay()],
                [
                    'merchant_id' => $merchant->id,
                    'plan_id' => $plan->id,
                    'ends_at' => $currentStart,
                    'base_price' => $plan->base_price,
                    'included_units' => $plan->included_units,
                    'overage_rate' => $plan->overage_rate,
                ]
            );

            $this->recordDistributedUsage($merchant, $customer, $subscription, $previousStart, $currentStart, $totals[$index], 'invoice', $index);
            $subscription->update(['status' => 'cancelled']);
            app(InvoiceBuilder::class)->build($subscription->fresh());
        }
    }

    private function aggregateAll(Merchant $merchant): void
    {
        $service = app(DailyUsageAggregationService::class);
        $pairs = \App\Models\UsageEvent::query()
            ->where('merchant_id', $merchant->id)
            ->select(['customer_id', 'usage_date'])
            ->distinct()
            ->get();

        foreach ($pairs as $pair) {
            $service->aggregate($merchant->id, (int) $pair->customer_id, $pair->usage_date->toDateString());
        }
    }
}
