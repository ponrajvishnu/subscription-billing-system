<?php

namespace App\Services\Billing;

class DecimalCalculator
{
    public function multiply(string $left, string $right, int $scale = 6): string
    {
        return bcmul($left, $right, $scale);
    }

    public function divide(string $numerator, string $denominator, int $scale = 6): string
    {
        if (bccomp($denominator, '0', 6) === 0) {
            throw new \InvalidArgumentException('Cannot divide by zero.');
        }

        return bcdiv($numerator, $denominator, $scale);
    }

    public function subtractNonNegative(string $left, string $right): string
    {
        return bccomp($left, $right, 6) >= 0 ? bcsub($left, $right, 6) : '0';
    }

    public function roundMoney(string $amount): string
    {
        $negative = substr($amount, 0, 1) === '-';
        $absolute = ltrim($amount, '-');
        $cents = (int) bcadd(bcmul($absolute, '100', 3), '0.5', 0);
        $whole = intdiv($cents, 100);
        $fraction = str_pad((string) ($cents % 100), 2, '0', STR_PAD_LEFT);
        $rounded = $whole . '.' . $fraction;

        return $negative ? '-' . $rounded : $rounded;
    }

    public function sum(array $amounts): string
    {
        $total = '0';
        foreach ($amounts as $amount) {
            $total = bcadd($total, (string) $amount, 6);
        }

        return $total;
    }
}
