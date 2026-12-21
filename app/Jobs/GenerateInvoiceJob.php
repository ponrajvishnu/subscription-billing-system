<?php

namespace App\Jobs;

use App\Models\Subscription;
use App\Services\Billing\InvoiceBuilder;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

class GenerateInvoiceJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public $tries = 3;
    public $backoff = [30, 120];

    public function __construct(public int $subscriptionId)
    {
    }

    public function handle(InvoiceBuilder $builder): void
    {
        $subscription = Subscription::with('periods')->findOrFail($this->subscriptionId);
        $builder->build($subscription);
    }
}
