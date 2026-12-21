<?php

namespace App\Jobs;

use App\Services\DailyUsageAggregationService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

class AggregateDailyUsageJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public $tries = 3;
    public $backoff = [30, 120];
    public $timeout = 300;

    public function __construct(
        public int $merchantId,
        public int $customerId,
        public string $usageDate
    ) {
    }

    public function handle(DailyUsageAggregationService $service): void
    {
        $service->aggregate($this->merchantId, $this->customerId, $this->usageDate);
    }
}
