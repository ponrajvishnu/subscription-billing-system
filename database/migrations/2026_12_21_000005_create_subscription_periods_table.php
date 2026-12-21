<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::create('subscription_periods', function (Blueprint $table) {
            $table->id();
            $table->foreignId('merchant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('subscription_id')->constrained()->cascadeOnDelete();
            $table->foreignId('plan_id')->constrained()->restrictOnDelete();
            $table->timestamp('starts_at');
            $table->timestamp('ends_at')->nullable();
            $table->decimal('base_price', 18, 2);
            $table->unsignedBigInteger('included_units');
            $table->decimal('overage_rate', 18, 6);
            $table->timestamps();

            $table->index(['subscription_id', 'starts_at', 'ends_at']);
            $table->index(['merchant_id', 'starts_at', 'ends_at']);
        });
    }

    public function down()
    {
        Schema::dropIfExists('subscription_periods');
    }
};
