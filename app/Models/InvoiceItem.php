<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class InvoiceItem extends Model
{
    use HasFactory;

    protected $fillable = [
        'invoice_id',
        'subscription_period_id',
        'description',
        'item_type',
        'units',
        'unit_amount',
        'amount',
    ];

    protected $casts = [
        'units' => 'integer',
        'unit_amount' => 'decimal:6',
        'amount' => 'decimal:2',
    ];

    public function invoice()
    {
        return $this->belongsTo(Invoice::class);
    }

    public function subscriptionPeriod()
    {
        return $this->belongsTo(SubscriptionPeriod::class);
    }
}
