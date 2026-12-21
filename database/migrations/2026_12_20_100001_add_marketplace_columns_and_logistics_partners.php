<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->string('role', 20)->default('buyer')->index();
            $table->string('location')->nullable();
            $table->string('province')->nullable();
            $table->boolean('is_premium_supplier')->default(false);
            $table->unsignedBigInteger('escrow_balance')->default(0);
        });

        Schema::table('products', function (Blueprint $table): void {
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->boolean('accepts_bulk')->default(false);
            $table->unsignedInteger('bulk_min_qty')->nullable();
            $table->boolean('is_premium')->default(false);
        });

        Schema::create('logistics_partners', function (Blueprint $table): void {
            $table->id();
            $table->string('name');
            $table->string('code')->unique();
            $table->boolean('is_sponsored')->default(false);
            $table->boolean('is_default')->default(false);
            $table->decimal('fee_discount_percent', 4, 2)->default(0);
            $table->unsignedBigInteger('base_shipping_cost')->default(0);
            $table->string('estimated_days')->default('1-2 hari');
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::table('orders', function (Blueprint $table): void {
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('seller_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('logistics_partner_id')->nullable()->constrained('logistics_partners')->nullOnDelete();
            $table->decimal('platform_fee_rate', 4, 2)->default(0);
            $table->unsignedBigInteger('platform_fee')->default(0);
            $table->string('escrow_status', 30)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('logistics_partner_id');
            $table->dropConstrainedForeignId('seller_id');
            $table->dropConstrainedForeignId('user_id');
            $table->dropColumn(['platform_fee_rate', 'platform_fee', 'escrow_status']);
        });

        Schema::dropIfExists('logistics_partners');

        Schema::table('products', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('user_id');
            $table->dropColumn(['accepts_bulk', 'bulk_min_qty', 'is_premium']);
        });

        Schema::table('users', function (Blueprint $table): void {
            $table->dropColumn(['role', 'location', 'province', 'is_premium_supplier', 'escrow_balance']);
        });
    }
};
