<?php

namespace Tests\Feature\Database;

use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class BillingSchemaTest extends TestCase
{
    public function test_billing_tables_exist()
    {
        foreach ([
            'merchants',
            'plans',
            'customers',
            'subscriptions',
            'subscription_periods',
            'usage_events',
            'daily_usage_summaries',
            'invoices',
            'invoice_items',
        ] as $table) {
            $this->assertTrue(Schema::hasTable($table), "Missing table: {$table}");
        }
    }

    public function test_usage_and_invoice_idempotency_columns_exist()
    {
        $this->assertTrue(Schema::hasColumns('usage_events', [
            'merchant_id',
            'event_key',
            'usage_date',
            'units',
        ]));

        $this->assertTrue(Schema::hasColumns('invoices', [
            'subscription_id',
            'billing_period_start',
            'billing_period_end',
        ]));
    }
}
