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
        Schema::create('goals', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->onDelete('cascade');
            $table->string('name');
            $table->text('target_amount_encrypted'); // Encrypted target amount field
            $table->text('current_amount_encrypted')->nullable(); // Encrypted current amount field
            $table->enum('goal_type', ['emergency_fund', 'vacation', 'home_purchase', 'retirement', 'debt_payoff', 'other']);
            $table->date('target_date')->nullable();
            $table->boolean('is_completed')->default(false);
            $table->boolean('milestone_50_reached')->default(false);
            $table->boolean('milestone_100_reached')->default(false);
            $table->timestamps();

            // Indexes for performance
            $table->index(['user_id', 'goal_type'], 'idx_user_type');
            $table->index('is_completed', 'idx_completed');
            $table->index('goal_type', 'idx_goal_type');
            $table->index(['milestone_50_reached', 'milestone_100_reached'], 'idx_milestones');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('goals');
    }
};
