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
        Schema::create('bank_connections', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->onDelete('cascade');
            $table->string('bank_name');
            $table->text('account_id_encrypted')->nullable(); // Encrypted account ID field
            $table->enum('connection_status', ['active', 'inactive', 'error'])->default('active');
            $table->timestamp('last_sync')->nullable();
            $table->timestamps();

            // Indexes for performance
            $table->index('user_id', 'idx_user_id');
            $table->index('connection_status', 'idx_connection_status');
            $table->index(['user_id', 'connection_status'], 'idx_user_status');
            $table->index('last_sync', 'idx_last_sync');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('bank_connections');
    }
};
