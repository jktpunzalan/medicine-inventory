<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('forecast_settings', function (Blueprint $table) {
            $table->id();
            $table->unsignedInteger('lead_time_months')->default(3);
            $table->unsignedInteger('safety_stock_months')->default(1);
            $table->unsignedInteger('target_months')->default(3);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('forecast_settings');
    }
};
