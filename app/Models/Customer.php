<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Customer extends Model
{
    use HasFactory;

    protected $fillable = ['merchant_id', 'name', 'email'];

    public function merchant()
    {
        return $this->belongsTo(Merchant::class);
    }

    public function subscriptions()
    {
        return $this->hasMany(Subscription::class);
    }

    public function usageEvents()
    {
        return $this->hasMany(UsageEvent::class);
    }

    public function dailyUsageSummaries()
    {
        return $this->hasMany(DailyUsageSummary::class);
    }

    public function invoices()
    {
        return $this->hasMany(Invoice::class);
    }
}
