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
        Schema::create('crypto_holdings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->onDelete('cascade');
            $table->string('crypto_symbol', 10); // BTC, ETH, SOL, SUI, TAO
            $table->string('crypto_name', 50); // Bitcoin, Ethereum, etc.
            $table->decimal('quantity', 20, 8); // Amount of crypto owned
            $table->decimal('purchase_price', 20, 2); // Price per unit when purchased
            $table->decimal('current_price', 20, 2)->nullable(); // Current market price
            $table->decimal('total_value', 20, 2); // quantity * current_price
            $table->timestamp('purchase_date')->nullable();
            $table->timestamps();
            
            $table->index('user_id');
            $table->index('crypto_symbol');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('crypto_holdings');
    }
};
