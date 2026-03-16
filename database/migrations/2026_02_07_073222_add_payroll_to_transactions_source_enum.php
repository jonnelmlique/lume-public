<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // Modify the enum column to include 'payroll'
        DB::statement("ALTER TABLE transactions MODIFY COLUMN source ENUM('liquid_balance', 'savings', 'investment', 'payroll', 'other') NULL");
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Remove 'payroll' from the enum
        DB::statement("ALTER TABLE transactions MODIFY COLUMN source ENUM('liquid_balance', 'savings', 'investment', 'other') NULL");
    }
};
