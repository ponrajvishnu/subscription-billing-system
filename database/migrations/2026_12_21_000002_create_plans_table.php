<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::create('plans', function (Blueprint $table) {
            $table->id();
            $table->foreignId('merchant_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->decimal('base_price', 18, 2);
            $table->string('billing_cycle');
            $table->unsignedBigInteger('included_units');
            $table->decimal('overage_rate', 18, 6);
            $table->timestamps();

            $table->index(['merchant_id', 'billing_cycle']);
        });
    }

    public function down()
    {
        Schema::dropIfExists('plans');
    }
};
