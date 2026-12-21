<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Plan extends Model
{
    use HasFactory;

    protected $fillable = [
        'merchant_id',
        'name',
        'base_price',
        'billing_cycle',
        'included_units',
        'overage_rate',
    ];

    protected $casts = [
        'base_price' => 'decimal:2',
        'overage_rate' => 'decimal:6',
        'included_units' => 'integer',
    ];

    public function merchant()
    {
        return $this->belongsTo(Merchant::class);
    }

    public function subscriptions()
    {
        return $this->hasMany(Subscription::class);
    }

    public function subscriptionPeriods()
    {
        return $this->hasMany(SubscriptionPeriod::class);
    }
}
