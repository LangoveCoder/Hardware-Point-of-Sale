<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('expense_entries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->date('entry_date');
            $table->decimal('amount', 12, 2);
            $table->string('category', 50); // personal | investment | operational | other
            $table->string('description', 255);
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->index(['entry_date', 'category']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('expense_entries');
    }
};
