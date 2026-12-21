<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::create('daily_usage_summaries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('merchant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('customer_id')->constrained()->cascadeOnDelete();
            $table->date('usage_date');
            $table->unsignedBigInteger('units');
            $table->timestamps();

            $table->unique(['merchant_id', 'customer_id', 'usage_date']);
            $table->index(['merchant_id', 'usage_date']);
            $table->index(['customer_id', 'usage_date']);
        });
    }

    public function down()
    {
        Schema::dropIfExists('daily_usage_summaries');
    }
};
