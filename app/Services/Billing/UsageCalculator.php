<?php

namespace App\Services\Billing;

class UsageCalculator
{
    public function calculate(int $usage, int $includedUnits, string $overageRate): array
    {
        $overageUnits = max(0, $usage - $includedUnits);
        $decimal = app(DecimalCalculator::class);

        return [
            'usage' => $usage,
            'included_units' => $includedUnits,
            'overage_units' => $overageUnits,
            'overage_amount' => $decimal->roundMoney(
                $decimal->multiply((string) $overageUnits, $overageRate, 6)
            ),
        ];
    }
}
