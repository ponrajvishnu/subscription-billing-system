<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class SubscriptionPeriodUsageSummary extends Model
{
    use HasFactory;

    protected $table = 'period_usage_summaries';

    protected $fillable = [
        'merchant_id',
        'customer_id',
        'subscription_period_id',
        'usage_date',
        'units',
    ];

    protected $casts = [
        'usage_date' => 'date',
        'units' => 'integer',
    ];

    public function period()
    {
        return $this->belongsTo(SubscriptionPeriod::class, 'subscription_period_id');
    }
}
