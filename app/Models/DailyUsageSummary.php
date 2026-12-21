<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class DailyUsageSummary extends Model
{
    use HasFactory;

    protected $fillable = ['merchant_id', 'customer_id', 'usage_date', 'units'];

    protected $casts = [
        'usage_date' => 'date',
        'units' => 'integer',
    ];

    public function merchant()
    {
        return $this->belongsTo(Merchant::class);
    }

    public function customer()
    {
        return $this->belongsTo(Customer::class);
    }
}
