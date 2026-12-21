<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::create('invoice_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('invoice_id')->constrained()->cascadeOnDelete();
            $table->foreignId('subscription_period_id')->nullable()->constrained()->nullOnDelete();
            $table->string('description');
            $table->string('item_type');
            $table->unsignedBigInteger('units')->default(0);
            $table->decimal('unit_amount', 18, 6)->default(0);
            $table->decimal('amount', 18, 2);
            $table->timestamps();

            $table->index(['invoice_id', 'item_type']);
        });
    }

    public function down()
    {
        Schema::dropIfExists('invoice_items');
    }
};
