<?php

namespace App\Services;

use App\Models\DailyUsageSummary;
use App\Models\Merchant;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class DashboardService
{
    public function get(Merchant $merchant): array
    {
        $key = "billing:merchant:{$merchant->id}:dashboard";

        return Cache::remember($key, 60, function () use ($merchant) {
            return $this->build($merchant);
        });
    }

    public function forget(int $merchantId): void
    {
        Cache::forget("billing:merchant:{$merchantId}:dashboard");
    }

    private function build(Merchant $merchant): array
    {
        $now = CarbonImmutable::now();
        $monthStart = $now->startOfMonth();
        $monthEnd = $now->addMonth()->startOfMonth();
        $today = $now->startOfDay();

        $activeSubscriptions = $merchant->subscriptions()
            ->where('status', 'active')
            ->with(['customer', 'plan'])
            ->orderBy('id')
            ->get();

        $context = $activeSubscriptions->first();
        $cycleStart = $context && $context->billing_period_start
            ? CarbonImmutable::parse($context->billing_period_start)
            : $monthStart;
        $cycleEnd = $context && $context->billing_period_end
            ? CarbonImmutable::parse($context->billing_period_end)
            : $monthEnd;

        $cycleUsage = (int) DailyUsageSummary::query()
            ->where('merchant_id', $merchant->id)
            ->where('usage_date', '>=', $cycleStart->toDateString())
            ->where('usage_date', '<=', ($today->lessThan($cycleEnd) ? $today : $cycleEnd->subDay())->toDateString())
            ->sum('units');

        $topRows = DailyUsageSummary::query()
            ->where('daily_usage_summaries.merchant_id', $merchant->id)
            ->whereBetween('usage_date', [$monthStart->toDateString(), $today->toDateString()])
            ->join('customers', 'customers.id', '=', 'daily_usage_summaries.customer_id')
            ->select(
                'daily_usage_summaries.customer_id',
                'customers.name as customer_name',
                DB::raw('SUM(daily_usage_summaries.units) as total_units')
            )
            ->groupBy('daily_usage_summaries.customer_id')
            ->orderByDesc('total_units')
            ->limit(5)
            ->get();

        $top = $topRows->map(fn ($row) => [
            'customer_id' => (int) $row->customer_id,
            'customer_name' => $row->customer_name,
            'usage' => (int) $row->total_units,
        ]);

        $customerIds = $merchant->customers()->pluck('id');
        $previous = DailyUsageSummary::query()
            ->where('merchant_id', $merchant->id)
            ->whereBetween('usage_date', [
                $monthStart->subMonth()->toDateString(),
                $monthStart->subDay()->toDateString(),
            ])
            ->select('customer_id', DB::raw('SUM(units) as total_units'))
            ->groupBy('customer_id')
            ->pluck('total_units', 'customer_id');

        $current = DailyUsageSummary::query()
            ->where('merchant_id', $merchant->id)
            ->whereBetween('usage_date', [$monthStart->toDateString(), $today->toDateString()])
            ->select('customer_id', DB::raw('SUM(units) as total_units'))
            ->groupBy('customer_id')
            ->pluck('total_units', 'customer_id');

        $churn = [];
        $names = $merchant->customers()->whereIn('id', $customerIds)->pluck('name', 'id');
        foreach ($current as $customerId => $currentUsage) {
            $previousUsage = (int) ($previous[$customerId] ?? 0);
            if ($previousUsage > 0 && (int) $currentUsage / $previousUsage < 0.5) {
                $churn[] = [
                    'customer_id' => (int) $customerId,
                    'customer_name' => $names[$customerId] ?? null,
                    'previous_usage' => $previousUsage,
                    'current_usage' => (int) $currentUsage,
                    'drop_percentage' => round((1 - ((int) $currentUsage / $previousUsage)) * 100, 2),
                ];
            }
        }

        $trend = DailyUsageSummary::query()
            ->where('merchant_id', $merchant->id)
            ->whereBetween('usage_date', [$today->subDays(29)->toDateString(), $today->toDateString()])
            ->select('usage_date', DB::raw('SUM(units) as total_units'))
            ->groupBy('usage_date')
            ->orderBy('usage_date')
            ->get()
            ->keyBy(fn ($row) => $row->usage_date->toDateString());

        $dailyTrend = [];
        for ($date = $today->subDays(29); $date->lte($today); $date = $date->addDay()) {
            $row = $trend->get($date->toDateString());
            $dailyTrend[] = [
                'date' => $date->toDateString(),
                'usage' => $row ? (int) $row->total_units : 0,
            ];
        }

        $subscriptionCustomerIds = $activeSubscriptions->pluck('customer_id')->unique()->values()->all();
        $projectedUsageRows = count($subscriptionCustomerIds) === 0
            ? collect()
            : DailyUsageSummary::query()
                ->where('merchant_id', $merchant->id)
                ->whereIn('customer_id', $subscriptionCustomerIds)
                ->where('usage_date', '>=', $monthStart->toDateString())
                ->where('usage_date', '<=', $today->toDateString())
                ->get(['customer_id', 'usage_date', 'units']);

        $projectedOverage = '0.00';
        foreach ($activeSubscriptions as $subscription) {
            $plan = $subscription->plan;
            if (! $plan) {
                continue;
            }

            $start = $subscription->billing_period_start
                ? CarbonImmutable::parse($subscription->billing_period_start)
                : $monthStart;
            $end = $subscription->billing_period_end
                ? CarbonImmutable::parse($subscription->billing_period_end)
                : $monthEnd;
            $elapsedStart = $start->greaterThan($monthStart) ? $start : $monthStart;
            $elapsedDays = max(1, $elapsedStart->diffInDays($today->addDay()));
            $cycleDays = max(1, $start->diffInDays($end));
            $usage = (int) $projectedUsageRows
                ->where('customer_id', $subscription->customer_id)
                ->filter(function ($row) use ($elapsedStart, $today) {
                    $date = $row->usage_date;

                    return $date->greaterThanOrEqualTo($elapsedStart)
                        && $date->lessThanOrEqualTo($today);
                })
                ->sum('units');
            $projectedUsage = (int) floor(($usage / $elapsedDays) * $cycleDays);
            $overage = max(0, $projectedUsage - (int) $plan->included_units);
            $projectedOverage = bcadd(
                $projectedOverage,
                bcmul((string) $overage, (string) $plan->overage_rate, 2),
                2
            );
        }

        $planResource = $context && $context->plan ? [
            'id' => $context->plan->id,
            'name' => $context->plan->name,
            'base_price' => $context->plan->base_price,
            'billing_cycle' => $context->plan->billing_cycle,
            'included_units' => $context->plan->included_units,
            'overage_rate' => $context->plan->overage_rate,
        ] : null;

        return [
            'merchant_id' => $merchant->id,
            'current_cycle_usage' => $cycleUsage,
            'total_included_usage_allowance' => $planResource ? (int) $planResource['included_units'] : 0,
            'projected_overage_revenue' => $projectedOverage,
            'active_plan' => $planResource,
            'top_customers_this_month' => $top,
            'churn_risk' => $churn,
            'daily_usage_trend' => $dailyTrend,
            'system_status' => [
                'pricing_cache' => ['status' => 'available', 'store' => config('cache.default')],
                'aggregation_queue' => ['status' => config('queue.default') === 'sync' ? 'synchronous' : 'configured', 'connection' => config('queue.default')],
                'usage_api_rate_limiting' => [
                    'status' => 'configured',
                    'limit_per_minute' => config('billing.usage_rate_limit_per_minute'),
                ],
            ],
        ];
    }
}
