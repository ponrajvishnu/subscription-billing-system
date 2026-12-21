<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::create('period_usage_summaries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('merchant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('customer_id')->constrained()->cascadeOnDelete();
            $table->foreignId('subscription_period_id')->constrained()->cascadeOnDelete();
            $table->date('usage_date');
            $table->unsignedBigInteger('units');
            $table->timestamps();

            $table->unique(
                ['subscription_period_id', 'usage_date'],
                'period_usage_period_date_unique'
            );
            $table->index(['merchant_id', 'customer_id', 'usage_date']);
        });
    }

    public function down()
    {
        Schema::dropIfExists('period_usage_summaries');
    }
};
