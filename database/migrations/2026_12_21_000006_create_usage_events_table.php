<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::create('usage_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('merchant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('customer_id')->constrained()->cascadeOnDelete();
            $table->foreignId('subscription_id')->constrained()->cascadeOnDelete();
            $table->foreignId('subscription_period_id')->constrained()->cascadeOnDelete();
            $table->string('event_key', 191);
            $table->date('usage_date');
            $table->unsignedBigInteger('units');
            $table->timestamp('recorded_at');
            $table->timestamps();

            $table->unique(['merchant_id', 'event_key']);
            $table->index(['customer_id', 'usage_date']);
            $table->index(['subscription_period_id', 'usage_date']);
            $table->index(['merchant_id', 'usage_date', 'customer_id']);
        });
    }

    public function down()
    {
        Schema::dropIfExists('usage_events');
    }
};
