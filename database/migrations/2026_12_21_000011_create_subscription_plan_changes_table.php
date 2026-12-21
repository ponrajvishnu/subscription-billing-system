<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::create('subscription_plan_changes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('merchant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('subscription_id')->constrained()->cascadeOnDelete();
            $table->foreignId('previous_plan_id')->nullable()->constrained('plans')->nullOnDelete();
            $table->foreignId('new_plan_id')->constrained('plans')->restrictOnDelete();
            $table->foreignId('previous_period_id')->nullable()->constrained('subscription_periods')->nullOnDelete();
            $table->foreignId('new_period_id')->nullable()->constrained('subscription_periods')->nullOnDelete();
            $table->timestamp('effective_at');
            $table->timestamps();

            $table->unique(['subscription_id', 'effective_at'], 'plan_change_subscription_effective_unique');
            $table->index(['subscription_id', 'effective_at']);
        });
    }

    public function down()
    {
        Schema::dropIfExists('subscription_plan_changes');
    }
};
