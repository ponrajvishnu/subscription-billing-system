<?php

namespace App\Services;

use App\Models\Customer;
use App\Models\Merchant;
use App\Models\Subscription;
use App\Models\SubscriptionPeriodUsageSummary;
use App\Models\UsageEvent;
use Carbon\Carbon;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;

class UsageService
{
    public function record(array $data): array
    {
        $merchant = Merchant::findOrFail($data['merchant_id']);
        $customer = Customer::where('merchant_id', $merchant->id)
            ->whereKey($data['customer_id'])
            ->firstOrFail();

        $existing = UsageEvent::where('merchant_id', $merchant->id)
            ->where('event_key', $data['idempotency_key'])
            ->first();

        if ($existing) {
            $occurredAt = Carbon::parse($data['occurred_at']);

            if (
                (int) $existing->customer_id !== (int) $customer->id
                || (int) $existing->units !== (int) $data['quantity']
                || $existing->recorded_at->eq($occurredAt) === false
            ) {
                throw new ConflictHttpException('Idempotency key has already been used with different usage data.');
            }

            return ['event' => $existing, 'created' => false];
        }

        $occurredAt = Carbon::parse($data['occurred_at']);

        $subscription = Subscription::where('merchant_id', $merchant->id)
            ->where('customer_id', $customer->id)
            ->where('status', 'active')
            ->orderByDesc('starts_at')
            ->first();

        if (! $subscription) {
            throw ValidationException::withMessages([
                'customer_id' => ['Customer does not have an active subscription.'],
            ]);
        }

        $period = $subscription->periods()
            ->where('merchant_id', $merchant->id)
            ->where('starts_at', '<=', $occurredAt)
            ->where(function ($query) use ($occurredAt) {
                $query->whereNull('ends_at')
                    ->orWhere('ends_at', '>', $occurredAt);
            })
            ->orderByDesc('starts_at')
            ->first();

        if (! $period) {
            throw ValidationException::withMessages([
                'occurred_at' => ['Occurred time is outside the active subscription period.'],
            ]);
        }

        $attributes = [
            'merchant_id' => $merchant->id,
            'customer_id' => $customer->id,
            'subscription_id' => $subscription->id,
            'subscription_period_id' => $period->id,
            'event_key' => $data['idempotency_key'],
            'usage_date' => $occurredAt->toDateString(),
            'units' => $data['quantity'],
            'recorded_at' => $occurredAt,
        ];

        try {
            $event = DB::transaction(function () use ($attributes) {
                $event = UsageEvent::create($attributes);
                $summary = SubscriptionPeriodUsageSummary::where([
                    'merchant_id' => $attributes['merchant_id'],
                    'customer_id' => $attributes['customer_id'],
                    'subscription_period_id' => $attributes['subscription_period_id'],
                    'usage_date' => $attributes['usage_date'],
                ])->lockForUpdate()->first();

                if ($summary) {
                    $summary->increment('units', (int) $attributes['units']);
                } else {
                    SubscriptionPeriodUsageSummary::create([
                        'merchant_id' => $attributes['merchant_id'],
                        'customer_id' => $attributes['customer_id'],
                        'subscription_period_id' => $attributes['subscription_period_id'],
                        'usage_date' => $attributes['usage_date'],
                        'units' => $attributes['units'],
                    ]);
                }

                return $event;
            });

            return ['event' => $event, 'created' => true];
        } catch (QueryException $exception) {
            if (! $this->isUniqueConstraintViolation($exception)) {
                throw $exception;
            }

            $event = UsageEvent::where('merchant_id', $merchant->id)
                ->where('event_key', $data['idempotency_key'])
                ->first();

            if (! $event) {
                throw $exception;
            }

            if (
                (int) $event->customer_id !== (int) $customer->id
                || (int) $event->units !== (int) $data['quantity']
                || ! $event->recorded_at->eq($occurredAt)
            ) {
                throw new ConflictHttpException('Idempotency key has already been used with different usage data.');
            }

            return ['event' => $event, 'created' => false];
        }
    }

    private function isUniqueConstraintViolation(QueryException $exception): bool
    {
        $errorCode = (string) $exception->errorInfo[1];
        $sqlState = (string) ($exception->errorInfo[0] ?? '');

        return $errorCode === '1062' || $sqlState === '23000';
    }
}
