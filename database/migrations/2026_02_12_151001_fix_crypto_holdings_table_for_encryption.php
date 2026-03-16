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
        Schema::table('crypto_holdings', function (Blueprint $table) {
            // Change encrypted fields from decimal to text to support encryption
            $table->text('quantity')->change();
            $table->text('purchase_price')->change();
            $table->text('total_value')->change();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('crypto_holdings', function (Blueprint $table) {
            // Revert back to decimal
            $table->decimal('quantity', 20, 8)->change();
            $table->decimal('purchase_price', 20, 2)->change();
            $table->decimal('total_value', 20, 2)->change();
        });
    }
};
