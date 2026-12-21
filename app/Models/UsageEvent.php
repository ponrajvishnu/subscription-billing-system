<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class UsageEvent extends Model
{
    use HasFactory;

    protected $fillable = [
        'merchant_id',
        'customer_id',
        'subscription_id',
        'subscription_period_id',
        'event_key',
        'usage_date',
        'units',
        'recorded_at',
    ];

    protected $casts = [
        'usage_date' => 'date',
        'units' => 'integer',
        'recorded_at' => 'datetime',
    ];

    public function merchant()
    {
        return $this->belongsTo(Merchant::class);
    }

    public function customer()
    {
        return $this->belongsTo(Customer::class);
    }

    public function subscription()
    {
        return $this->belongsTo(Subscription::class);
    }

    public function subscriptionPeriod()
    {
        return $this->belongsTo(SubscriptionPeriod::class);
    }
}
