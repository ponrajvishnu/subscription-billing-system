<?php

namespace App\Console\Commands;

use App\Jobs\AggregateDailyUsageJob;
use App\Models\UsageEvent;
use Illuminate\Console\Command;

class DispatchDailyUsageAggregationCommand extends Command
{
    protected $signature = 'usage:aggregate-daily {date? : Usage date (YYYY-MM-DD; defaults to yesterday)}';
    protected $description = 'Dispatch daily usage aggregation jobs';

    public function handle()
    {
        $date = $this->argument('date')
            ?: now()->subDay()->toDateString();

        $dispatched = 0;
        $dispatchedKeys = [];

        UsageEvent::query()
            ->whereDate('usage_date', $date)
            ->select(['id', 'merchant_id', 'customer_id'])
            ->chunkById(1000, function ($events) use ($date, &$dispatched, &$dispatchedKeys) {
                foreach ($events as $event) {
                    $key = $event->merchant_id . ':' . $event->customer_id;

                    if (isset($dispatchedKeys[$key])) {
                        continue;
                    }

                    $dispatchedKeys[$key] = true;
                    $dispatched++;
                    AggregateDailyUsageJob::dispatch(
                        (int) $event->merchant_id,
                        (int) $event->customer_id,
                        $date
                    );
                }
            }, 'id', 'id');

        $this->info('Dispatched ' . $dispatched . ' daily usage aggregation job(s) for ' . $date . '.');

        return Command::SUCCESS;
    }
}
