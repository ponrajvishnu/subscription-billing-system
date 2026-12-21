<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::table('usage_events', function (Blueprint $table) {
            $table->index(
                ['merchant_id', 'customer_id', 'usage_date'],
                'usage_events_aggregation_index'
            );
        });
    }

    public function down()
    {
        Schema::table('usage_events', function (Blueprint $table) {
            $table->dropIndex('usage_events_aggregation_index');
        });
    }
};
