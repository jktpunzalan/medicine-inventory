<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('deliveries', function (Blueprint $table) {
            $table->id();
            $table->string('atc_code');
            $table->date('delivery_date')->default(DB::raw('CURRENT_DATE'));
            $table->unsignedInteger('quantity_received');
            $table->string('delivery_reference_no', 100)->nullable();
            $table->string('delivery_source', 150)->nullable();
            $table->string('remarks', 500)->nullable();
            $table->foreignId('created_by')->constrained('users');
            $table->timestamps();

            $table->foreign('atc_code')
                ->references('atc_code')
                ->on('items')
                ->cascadeOnUpdate();

            $table->index(['atc_code', 'delivery_date']);
            $table->index('delivery_date');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('deliveries');
    }
};
