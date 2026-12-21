<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::create('invoices', function (Blueprint $table) {
            $table->id();
            $table->foreignId('merchant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('customer_id')->constrained()->cascadeOnDelete();
            $table->foreignId('subscription_id')->constrained()->cascadeOnDelete();
            $table->date('billing_period_start');
            $table->date('billing_period_end');
            $table->decimal('subtotal', 18, 2);
            $table->decimal('total', 18, 2);
            $table->string('status');
            $table->timestamps();

            $table->unique(['subscription_id', 'billing_period_start', 'billing_period_end'], 'invoices_subscription_period_unique');
            $table->index(['merchant_id', 'billing_period_end', 'status']);
            $table->index(['customer_id', 'billing_period_end']);
        });
    }

    public function down()
    {
        Schema::dropIfExists('invoices');
    }
};
