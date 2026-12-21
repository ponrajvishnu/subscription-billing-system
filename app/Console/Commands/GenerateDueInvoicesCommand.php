<?php

namespace App\Console\Commands;

use App\Jobs\GenerateInvoiceJob;
use App\Models\Subscription;
use Illuminate\Console\Command;

class GenerateDueInvoicesCommand extends Command
{
    protected $signature = 'billing:generate-due';
    protected $description = 'Dispatch invoice generation for due subscription periods';

    public function handle()
    {
        $count = 0;

        Subscription::query()
            ->whereNotNull('billing_period_end')
            ->whereDate('billing_period_end', '<=', now()->toDateString())
            ->where('status', 'active')
            ->select(['id'])
            ->chunkById(500, function ($subscriptions) use (&$count) {
                foreach ($subscriptions as $subscription) {
                    GenerateInvoiceJob::dispatch($subscription->id);
                    $count++;
                }
            });

        $this->info("Dispatched {$count} invoice job(s).");

        return Command::SUCCESS;
    }
}
