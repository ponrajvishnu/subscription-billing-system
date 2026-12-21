<?php

namespace App\Services\Billing;

use App\Models\Invoice;
use App\Models\Subscription;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;

class InvoiceBuilder
{
    public function __construct(private BillingCalculationService $calculation)
    {
    }

    public function build(Subscription $subscription): array
    {
        $calculation = $this->calculation->calculate($subscription);

        $periodStart = $subscription->billing_period_start;
        $periodEnd = $subscription->billing_period_end;

        $existing = Invoice::where([
            'subscription_id' => $subscription->id,
            'billing_period_start' => $periodStart,
            'billing_period_end' => $periodEnd,
        ])->first();

        if ($existing) {
            return ['invoice' => $existing->load('items'), 'created' => false];
        }

        try {
            $invoice = DB::transaction(function () use ($subscription, $calculation, $periodStart, $periodEnd) {
                $invoice = Invoice::create([
                    'merchant_id' => $subscription->merchant_id,
                    'customer_id' => $subscription->customer_id,
                    'subscription_id' => $subscription->id,
                    'billing_period_start' => $periodStart,
                    'billing_period_end' => $periodEnd,
                    'subtotal' => $calculation['subtotal'],
                    'total' => $calculation['total'],
                    'status' => 'generated',
                ]);

                foreach ($calculation['items'] as $item) {
                    $invoice->items()->create($item);
                }

                return $invoice->load('items');
            });

            return ['invoice' => $invoice, 'created' => true];
        } catch (QueryException $exception) {
            $existing = Invoice::where([
                'subscription_id' => $subscription->id,
                'billing_period_start' => $periodStart,
                'billing_period_end' => $periodEnd,
            ])->first();

            if ($existing) {
                return ['invoice' => $existing->load('items'), 'created' => false];
            }

            throw $exception;
        }
    }
}
