<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class SubscriptionPlanChange extends Model
{
    use HasFactory;

    protected $fillable = [
        'merchant_id',
        'subscription_id',
        'previous_plan_id',
        'new_plan_id',
        'previous_period_id',
        'new_period_id',
        'effective_at',
    ];

    protected $casts = [
        'effective_at' => 'datetime',
    ];

    public function subscription()
    {
        return $this->belongsTo(Subscription::class);
    }

    public function previousPlan()
    {
        return $this->belongsTo(Plan::class, 'previous_plan_id');
    }

    public function newPlan()
    {
        return $this->belongsTo(Plan::class, 'new_plan_id');
    }
}
