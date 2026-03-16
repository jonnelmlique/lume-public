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
        Schema::create('transactions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->onDelete('cascade');
            $table->text('amount_encrypted'); // Encrypted amount field
            $table->enum('category', ['spending', 'savings', 'investment']);
            $table->text('description_encrypted')->nullable(); // Encrypted description field
            $table->datetime('transaction_date');
            $table->string('currency', 3)->default('USD');
            $table->timestamps();

            // Indexes for performance
            $table->index(['user_id', 'transaction_date'], 'idx_user_date');
            $table->index('category', 'idx_category');
            $table->index('transaction_date', 'idx_transaction_date');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('transactions');
    }
};
