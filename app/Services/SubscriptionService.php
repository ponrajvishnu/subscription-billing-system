<?php

namespace App\Services;

use App\Models\Customer;
use App\Models\Merchant;
use App\Models\Plan;
use App\Models\Subscription;
use App\Models\SubscriptionPlanChange;
use App\Models\SubscriptionPeriod;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class SubscriptionService
{
    public function create(Merchant $merchant, Customer $customer, array $data): Subscription
    {
        $this->ensureCustomerOwnership($merchant, $customer);

        $plan = $merchant->plans()->whereKey($data['plan_id'])->firstOrFail();
        $this->validatePeriodDates($data);

        $activeExists = $customer->subscriptions()
            ->where('merchant_id', $merchant->id)
            ->where('status', 'active')
            ->exists();

        if ($activeExists) {
            throw ValidationException::withMessages([
                'customer_id' => ['Customer already has an active subscription.'],
            ]);
        }

        return DB::transaction(function () use ($merchant, $customer, $plan, $data) {
            $subscription = $customer->subscriptions()->create([
                'merchant_id' => $merchant->id,
                'plan_id' => $plan->id,
                'starts_at' => Carbon::parse($data['starts_at']),
                'ends_at' => null,
                'status' => 'active',
                'billing_period_start' => $data['billing_period_start'],
                'billing_period_end' => $data['billing_period_end'],
            ]);

            $this->createPeriod($merchant, $subscription, $plan, Carbon::parse($data['starts_at']), null);

            return $subscription->load('periods');
        });
    }

    public function find(Merchant $merchant, Customer $customer, int $subscriptionId): Subscription
    {
        $this->ensureCustomerOwnership($merchant, $customer);

        return $customer->subscriptions()
            ->where('merchant_id', $merchant->id)
            ->whereKey($subscriptionId)
            ->with('periods')
            ->firstOrFail();
    }

    public function changePlan(
        Merchant $merchant,
        Customer $customer,
        int $subscriptionId,
        array $data
    ): Subscription {
        $subscription = $this->find($merchant, $customer, $subscriptionId);
        $plan = $merchant->plans()->whereKey($data['plan_id'])->firstOrFail();

        if ($subscription->status !== 'active') {
            throw ValidationException::withMessages([
                'subscription' => ['Only active subscriptions can change plans.'],
            ]);
        }

        if ((int) $subscription->plan_id === (int) $plan->id) {
            throw ValidationException::withMessages([
                'plan_id' => ['Subscription is already on this plan.'],
            ]);
        }

        $effectiveAt = isset($data['effective_at'])
            ? Carbon::parse($data['effective_at'])
            : now();

        if ($effectiveAt->isFuture()) {
            throw ValidationException::withMessages([
                'effective_at' => ['Effective date cannot be in the future.'],
            ]);
        }

        if ($effectiveAt->lt(Carbon::parse($subscription->starts_at))) {
            throw ValidationException::withMessages([
                'effective_at' => ['Effective date cannot precede the subscription start.'],
            ]);
        }

        $cycleStart = Carbon::parse($subscription->billing_period_start)->startOfDay();
        $cycleEnd = Carbon::parse($subscription->billing_period_end)->startOfDay();

        if ($effectiveAt->lt($cycleStart) || $effectiveAt->gte($cycleEnd)) {
            throw ValidationException::withMessages([
                'effective_at' => ['Effective date must fall within the active billing cycle.'],
            ]);
        }

        return DB::transaction(function () use ($merchant, $subscription, $plan, $effectiveAt) {
            $lockedSubscription = Subscription::whereKey($subscription->id)->lockForUpdate()->firstOrFail();
            $periods = $lockedSubscription->periods()->lockForUpdate()->orderBy('starts_at')->get();
            $openPeriods = $periods->whereNull('ends_at');

            if ($openPeriods->count() !== 1) {
                throw ValidationException::withMessages([
                    'subscription' => ['Subscription must have exactly one open plan period.'],
                ]);
            }

            $containingPeriod = $periods->first(function (SubscriptionPeriod $period) use ($effectiveAt) {
                $startsAt = Carbon::parse($period->starts_at);
                $endsAt = $period->ends_at ? Carbon::parse($period->ends_at) : null;

                return $startsAt->lte($effectiveAt)
                    && (! $endsAt || $effectiveAt->lt($endsAt));
            });

            if (! $containingPeriod || $containingPeriod->ends_at !== null) {
                throw ValidationException::withMessages([
                    'effective_at' => ['Effective date must fall in the current open plan period.'],
                ]);
            }

            if ($effectiveAt->lte(Carbon::parse($containingPeriod->starts_at))) {
                throw ValidationException::withMessages([
                    'effective_at' => ['Effective date must be after the current plan period start.'],
                ]);
            }

            $previousPlanId = $containingPeriod->plan_id;
            $containingPeriod->update(['ends_at' => $effectiveAt]);

            $lockedSubscription->update(['plan_id' => $plan->id]);
            $newPeriod = $this->createPeriod(
                $merchant,
                $lockedSubscription,
                $plan,
                Carbon::instance($effectiveAt),
                null
            );

            SubscriptionPlanChange::create([
                'merchant_id' => $merchant->id,
                'subscription_id' => $lockedSubscription->id,
                'previous_plan_id' => $previousPlanId,
                'new_plan_id' => $plan->id,
                'previous_period_id' => $containingPeriod->id,
                'new_period_id' => $newPeriod->id,
                'effective_at' => $effectiveAt,
            ]);

            return $lockedSubscription->fresh('periods');
        });
    }

    private function ensureCustomerOwnership(Merchant $merchant, Customer $customer): void
    {
        if ((int) $customer->merchant_id !== (int) $merchant->id) {
            abort(404);
        }
    }

    private function validatePeriodDates(array $data): void
    {
        $startsAt = Carbon::parse($data['starts_at']);
        $periodStart = Carbon::parse($data['billing_period_start']);
        $periodEnd = Carbon::parse($data['billing_period_end']);

        if ($startsAt->gt($periodEnd) || $periodStart->gt($periodEnd)) {
            throw ValidationException::withMessages([
                'billing_period_end' => ['Billing period dates are invalid for the subscription start.'],
            ]);
        }
    }

    private function createPeriod(
        Merchant $merchant,
        Subscription $subscription,
        Plan $plan,
        Carbon $startsAt,
        ?Carbon $endsAt
    ): SubscriptionPeriod {
        return $subscription->periods()->create([
            'merchant_id' => $merchant->id,
            'plan_id' => $plan->id,
            'starts_at' => $startsAt,
            'ends_at' => $endsAt,
            'base_price' => $plan->base_price,
            'included_units' => $plan->included_units,
            'overage_rate' => $plan->overage_rate,
        ]);
    }
}
