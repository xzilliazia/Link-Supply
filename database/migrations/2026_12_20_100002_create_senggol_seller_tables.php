<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('demand_requests', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('buyer_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('category_id')->nullable()->constrained('categories')->nullOnDelete();
            $table->string('commodity');
            $table->string('location');
            $table->json('surrounding_areas')->nullable();
            $table->string('province')->nullable();
            $table->unsignedBigInteger('target_price');
            $table->string('price_unit', 20)->default('kg');
            $table->unsignedInteger('quantity');
            $table->boolean('is_bulk')->default(false);
            $table->text('notes')->nullable();
            $table->string('status', 20)->default('open')->index();
            $table->timestamps();
        });

        Schema::create('demand_matches', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('demand_request_id')->constrained('demand_requests')->cascadeOnDelete();
            $table->foreignId('seller_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('product_id')->nullable()->constrained('products')->nullOnDelete();
            $table->string('source', 20)->default('smart_match');
            $table->unsignedTinyInteger('matched_criteria_count')->default(0);
            $table->json('matched_criteria')->nullable();
            $table->string('status', 20)->default('notified')->index();
            $table->unsignedBigInteger('agreed_unit_price')->nullable();
            $table->unsignedBigInteger('discount_amount')->default(0);
            $table->unsignedInteger('agreed_quantity')->nullable();
            $table->foreignId('logistics_partner_id')->nullable()->constrained('logistics_partners')->nullOnDelete();
            $table->string('shipping_notes')->nullable();
            $table->timestamp('buyer_confirmed_at')->nullable();
            $table->timestamp('seller_confirmed_at')->nullable();
            $table->foreignId('order_id')->nullable()->constrained('orders')->nullOnDelete();
            $table->timestamps();

            $table->unique(['demand_request_id', 'seller_id']);
        });

        Schema::create('deal_messages', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('demand_match_id')->constrained('demand_matches')->cascadeOnDelete();
            $table->foreignId('sender_id')->constrained('users')->cascadeOnDelete();
            $table->text('body');
            $table->unsignedBigInteger('proposed_unit_price')->nullable();
            $table->unsignedInteger('proposed_quantity')->nullable();
            $table->timestamps();
        });

        Schema::create('senggol_notifications', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('type', 40)->index();
            $table->string('title');
            $table->text('body');
            $table->json('data')->nullable();
            $table->timestamp('read_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('senggol_notifications');
        Schema::dropIfExists('deal_messages');
        Schema::dropIfExists('demand_matches');
        Schema::dropIfExists('demand_requests');
    }
};
