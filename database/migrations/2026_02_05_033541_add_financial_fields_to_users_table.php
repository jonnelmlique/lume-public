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
        Schema::table('users', function (Blueprint $table) {
            $table->decimal('liquid_balance', 15, 2)->default(0.00)->after('password');
            $table->string('currency', 3)->default('USD')->after('liquid_balance');
            $table->json('notification_preferences')->nullable()->after('currency');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn([
                'liquid_balance',
                'currency',
                'notification_preferences'
            ]);
        });
    }
};
