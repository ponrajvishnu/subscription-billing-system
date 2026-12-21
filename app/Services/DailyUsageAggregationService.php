<?php

namespace App\Services;

use App\Models\DailyUsageSummary;
use App\Models\UsageEvent;
use App\Models\SubscriptionPeriodUsageSummary;
use Illuminate\Support\Facades\DB;

class DailyUsageAggregationService
{
    public function aggregate(int $merchantId, int $customerId, string $usageDate): DailyUsageSummary
    {
        $units = 0;
        $periodUnits = [];

        UsageEvent::query()
            ->where('merchant_id', $merchantId)
            ->where('customer_id', $customerId)
            ->whereDate('usage_date', $usageDate)
            ->select(['id', 'units', 'subscription_period_id'])
            ->chunkById(1000, function ($events) use (&$units, &$periodUnits) {
                foreach ($events as $event) {
                    $units += (int) $event->units;
                    $periodId = (int) $event->subscription_period_id;
                    $periodUnits[$periodId] = ($periodUnits[$periodId] ?? 0) + (int) $event->units;
                }
            }, 'id', 'id');

        return DB::transaction(function () use ($merchantId, $customerId, $usageDate, $units, $periodUnits) {
            $now = now();

            DailyUsageSummary::query()->upsert([[
                'merchant_id' => $merchantId,
                'customer_id' => $customerId,
                'usage_date' => $usageDate,
                'units' => $units,
                'created_at' => $now,
                'updated_at' => $now,
            ]], ['merchant_id', 'customer_id', 'usage_date'], ['units', 'updated_at']);

            SubscriptionPeriodUsageSummary::query()
                ->where('merchant_id', $merchantId)
                ->where('customer_id', $customerId)
                ->whereDate('usage_date', $usageDate)
                ->delete();

            foreach ($periodUnits as $periodId => $periodUnitCount) {
                SubscriptionPeriodUsageSummary::query()->upsert([[
                    'merchant_id' => $merchantId,
                    'customer_id' => $customerId,
                    'subscription_period_id' => $periodId,
                    'usage_date' => $usageDate,
                    'units' => $periodUnitCount,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]], ['subscription_period_id', 'usage_date'], ['units', 'updated_at']);
            }

            return DailyUsageSummary::query()->where([
                'merchant_id' => $merchantId,
                'customer_id' => $customerId,
                'usage_date' => $usageDate,
            ])->firstOrFail();
        });
    }
}
