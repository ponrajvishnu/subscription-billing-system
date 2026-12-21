<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class SubscriptionPeriod extends Model
{
    use HasFactory;

    protected $fillable = [
        'merchant_id',
        'subscription_id',
        'plan_id',
        'starts_at',
        'ends_at',
        'base_price',
        'included_units',
        'overage_rate',
    ];

    protected $casts = [
        'starts_at' => 'datetime',
        'ends_at' => 'datetime',
        'base_price' => 'decimal:2',
        'included_units' => 'integer',
        'overage_rate' => 'decimal:6',
    ];

    public function merchant()
    {
        return $this->belongsTo(Merchant::class);
    }

    public function subscription()
    {
        return $this->belongsTo(Subscription::class);
    }

    public function plan()
    {
        return $this->belongsTo(Plan::class);
    }

    public function usageEvents()
    {
        return $this->hasMany(UsageEvent::class);
    }

    public function invoiceItems()
    {
        return $this->hasMany(InvoiceItem::class);
    }
}
