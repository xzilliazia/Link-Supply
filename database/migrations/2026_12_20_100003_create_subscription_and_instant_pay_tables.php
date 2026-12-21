<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('buyer_subscriptions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('plan', 30);
            $table->string('status', 20)->default('active')->index();
            $table->unsignedBigInteger('monthly_price');
            $table->timestamp('starts_at');
            $table->timestamp('expires_at');
            $table->timestamps();
        });

        Schema::create('instant_pay_schedules', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('buyer_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('seller_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('product_id')->nullable()->constrained('products')->nullOnDelete();
            $table->string('item_name');
            $table->unsignedInteger('quantity');
            $table->unsignedBigInteger('unit_price');
            $table->unsignedBigInteger('total_amount');
            $table->string('frequency', 20)->default('daily');
            $table->date('schedule_date')->nullable();
            $table->unsignedTinyInteger('schedule_day_of_week')->nullable();
            $table->string('schedule_time', 5);
            $table->string('payment_method', 30);
            $table->foreignId('logistics_partner_id')->nullable()->constrained('logistics_partners')->nullOnDelete();
            $table->string('status', 20)->default('active')->index();
            $table->timestamp('next_run_at')->nullable();
            $table->timestamps();
        });

        Schema::create('instant_pay_transactions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('instant_pay_schedule_id')->constrained('instant_pay_schedules')->cascadeOnDelete();
            $table->foreignId('buyer_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('seller_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('order_id')->nullable()->constrained('orders')->nullOnDelete();
            $table->string('reference_code')->unique();
            $table->unsignedBigInteger('amount');
            $table->decimal('platform_fee_rate', 4, 2)->default(0);
            $table->unsignedBigInteger('platform_fee')->default(0);
            $table->unsignedBigInteger('seller_payout');
            $table->string('payment_method', 30);
            $table->string('escrow_status', 30)->default('held_in_supplylink')->index();
            $table->timestamp('paid_at')->nullable();
            $table->timestamp('confirmed_delivered_at')->nullable();
            $table->timestamp('released_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('instant_pay_transactions');
        Schema::dropIfExists('instant_pay_schedules');
        Schema::dropIfExists('buyer_subscriptions');
    }
};
