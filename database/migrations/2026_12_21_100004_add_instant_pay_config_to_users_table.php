<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->boolean('instant_pay_enabled')->default(false);
            $table->string('instant_pay_frequency', 20)->default('daily');
            $table->string('instant_pay_time', 5)->default('05:00');
            $table->string('instant_pay_method', 30)->default('gopay');
            $table->unsignedTinyInteger('instant_pay_day_of_week')->nullable();
            $table->date('instant_pay_date')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->dropColumn([
                'instant_pay_enabled',
                'instant_pay_frequency',
                'instant_pay_time',
                'instant_pay_method',
                'instant_pay_day_of_week',
                'instant_pay_date',
            ]);
        });
    }
};
