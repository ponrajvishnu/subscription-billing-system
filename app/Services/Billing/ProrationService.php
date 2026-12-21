<?php

namespace App\Services\Billing;

use Carbon\CarbonImmutable;

class ProrationService
{
    public function calculate(
        string $basePrice,
        CarbonImmutable $segmentStart,
        CarbonImmutable $segmentEnd,
        CarbonImmutable $cycleStart,
        CarbonImmutable $cycleEnd
    ): array {
        $activeStart = $segmentStart->greaterThanOrEqualTo($cycleStart) ? $segmentStart : $cycleStart;
        $activeEnd = $segmentEnd->lessThanOrEqualTo($cycleEnd) ? $segmentEnd : $cycleEnd;
        $cycleSeconds = max(1, $cycleEnd->timestamp - $cycleStart->timestamp);
        $activeSeconds = max(0, $activeEnd->timestamp - $activeStart->timestamp);
        $activeDaysValue = $activeSeconds / 86400;
        $cycleDaysValue = $cycleSeconds / 86400;
        $activeDays = floor($activeDaysValue) == $activeDaysValue ? (int) $activeDaysValue : $activeDaysValue;
        $cycleDays = floor($cycleDaysValue) == $cycleDaysValue ? (int) $cycleDaysValue : $cycleDaysValue;

        $decimal = app(DecimalCalculator::class);
        $amount = $decimal->multiply(
            $basePrice,
            $decimal->divide((string) $activeSeconds, (string) $cycleSeconds, 6),
            6
        );

        return [
            'active_days' => $activeDays,
            'cycle_days' => $cycleDays,
            'amount' => $decimal->roundMoney($amount),
        ];
    }
}
