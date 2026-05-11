<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('product_conversions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->string('from_unit', 20);
            $table->string('to_unit', 20);
            $table->decimal('factor', 14, 6);
            $table->string('rounding_mode', 24)->default('exact');
            $table->boolean('is_default_sale_unit')->default(false);
            $table->string('notes')->nullable();
            $table->timestamps();

            $table->unique(['product_id', 'from_unit', 'to_unit']);
            $table->index(['product_id', 'is_default_sale_unit']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('product_conversions');
    }
};
