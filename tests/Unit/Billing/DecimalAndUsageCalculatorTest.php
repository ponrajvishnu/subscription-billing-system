<?php

namespace Tests\Unit\Billing;

use App\Services\Billing\DecimalCalculator;
use App\Services\Billing\ProrationService;
use App\Services\Billing\UsageCalculator;
use Carbon\CarbonImmutable;
use Tests\TestCase;

class DecimalAndUsageCalculatorTest extends TestCase
{
    public function test_overage_boundaries()
    {
        $calculator = new UsageCalculator();

        $this->assertSame(0, $calculator->calculate(0, 100, '0.10')['overage_units']);
        $this->assertSame(0, $calculator->calculate(100, 100, '0.10')['overage_units']);
        $this->assertSame(1, $calculator->calculate(101, 100, '0.10')['overage_units']);
        $this->assertSame('0.10', $calculator->calculate(101, 100, '0.10')['overage_amount']);
    }

    public function test_proration_uses_actual_cycle_days()
    {
        $service = new ProrationService();
        $result = $service->calculate(
            '3000.00',
            CarbonImmutable::parse('2026-09-16'),
            CarbonImmutable::parse('2026-10-01'),
            CarbonImmutable::parse('2026-09-01'),
            CarbonImmutable::parse('2026-10-01')
        );

        $this->assertSame(15, $result['active_days']);
        $this->assertSame(30, $result['cycle_days']);
        $this->assertSame('1500.00', $result['amount']);
    }

    public function test_proration_preserves_intraday_active_seconds()
    {
        $service = new ProrationService();
        $result = $service->calculate(
            '3000.00',
            CarbonImmutable::parse('2026-09-16 12:00:00'),
            CarbonImmutable::parse('2026-10-01 00:00:00'),
            CarbonImmutable::parse('2026-09-01 00:00:00'),
            CarbonImmutable::parse('2026-10-01 00:00:00')
        );

        $this->assertEqualsWithDelta(14.5, (float) $result['active_days'], 0.0001);
        $this->assertSame(30, $result['cycle_days']);
        $this->assertSame('1450.00', $result['amount']);
    }

    public function test_money_rounding_is_decimal_safe()
    {
        $calculator = new DecimalCalculator();

        $this->assertSame('1.01', $calculator->roundMoney('1.005'));
        $this->assertSame('1.00', $calculator->roundMoney('1.004'));
    }
}
