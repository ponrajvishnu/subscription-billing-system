<?php

namespace App\Services\Billing;

use App\Models\DailyUsageSummary;
use App\Models\Subscription;
use App\Models\SubscriptionPeriodUsageSummary;
use Carbon\CarbonImmutable;

class BillingCalculationService
{
    public function __construct(
        private ProrationService $proration,
        private UsageCalculator $usageCalculator,
        private DecimalCalculator $decimal
    ) {
    }

    public function calculate(Subscription $subscription): array
    {
        $cycleStart = CarbonImmutable::parse($subscription->billing_period_start)->startOfDay();
        $cycleEnd = CarbonImmutable::parse($subscription->billing_period_end)->startOfDay();

        if (! $cycleEnd->greaterThan($cycleStart)) {
            throw new \InvalidArgumentException('Billing period end must be after start.');
        }

        $periods = $subscription->periods()
            ->orderBy('starts_at')
            ->get();

        $lines = [];
        $subtotalParts = [];

        foreach ($periods as $period) {
            $periodStart = CarbonImmutable::parse($period->starts_at);
            $periodEnd = $period->ends_at
                ? CarbonImmutable::parse($period->ends_at)
                : $cycleEnd;

            $overlapStart = $periodStart->greaterThan($cycleStart) ? $periodStart : $cycleStart;
            $overlapEnd = $periodEnd->lessThan($cycleEnd) ? $periodEnd : $cycleEnd;

            if (! $overlapEnd->greaterThan($overlapStart)) {
                continue;
            }

            $proration = $this->proration->calculate(
                (string) $period->base_price,
                $overlapStart,
                $overlapEnd,
                $cycleStart,
                $cycleEnd
            );

            $usageEndDate = $overlapEnd->format('H:i:s') === '00:00:00'
                ? $overlapEnd->subDay()->toDateString()
                : $overlapEnd->toDateString();

            $usage = (int) SubscriptionPeriodUsageSummary::query()
                ->where('subscription_period_id', $period->id)
                ->whereBetween('usage_date', [$overlapStart->toDateString(), $usageEndDate])
                ->sum('units');

            $usageCalculation = $this->usageCalculator->calculate(
                $usage,
                (int) $period->included_units,
                (string) $period->overage_rate
            );

            $lines[] = [
                'subscription_period_id' => $period->id,
                'description' => 'Base charge',
                'item_type' => 'base',
                'units' => 1,
                'unit_amount' => $proration['amount'],
                'amount' => $proration['amount'],
            ];
            $lines[] = [
                'subscription_period_id' => $period->id,
                'description' => 'Usage overage',
                'item_type' => 'overage',
                'units' => $usageCalculation['overage_units'],
                'unit_amount' => (string) $period->overage_rate,
                'amount' => $usageCalculation['overage_amount'],
            ];

            $subtotalParts[] = $proration['amount'];
            $subtotalParts[] = $usageCalculation['overage_amount'];
        }

        $total = $this->decimal->roundMoney($this->decimal->sum($subtotalParts));

        return [
            'subtotal' => $total,
            'total' => $total,
            'items' => $lines,
        ];
    }
}
