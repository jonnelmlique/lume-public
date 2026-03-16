<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Goal>
 */
class GoalFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $goalTypes = ['emergency_fund', 'vacation', 'home_purchase', 'retirement', 'debt_payoff', 'other'];
        $goalNames = [
            'emergency_fund' => 'Emergency Fund',
            'vacation' => 'Dream Vacation',
            'home_purchase' => 'New House Down Payment',
            'retirement' => 'Retirement Savings',
            'debt_payoff' => 'Debt Payoff',
            'other' => 'Other Goal'
        ];
        
        $goalType = $this->faker->randomElement($goalTypes);
        $targetAmount = $this->faker->randomFloat(2, 1000, 100000);
        $currentAmount = $this->faker->randomFloat(2, 0, $targetAmount * 0.8); // Up to 80% progress
        
        return [
            'user_id' => \App\Models\User::factory(),
            'name' => $goalNames[$goalType],
            'target_amount' => $targetAmount,
            'current_amount' => $currentAmount,
            'goal_type' => $goalType,
            'target_date' => $this->faker->optional()->dateTimeBetween('now', '+5 years'),
            'is_completed' => false,
            'milestone_50_reached' => ($currentAmount / $targetAmount) >= 0.5,
            'milestone_100_reached' => false,
        ];
    }

    /**
     * Indicate that the goal is completed.
     */
    public function completed(): static
    {
        return $this->state(fn (array $attributes) => [
            'current_amount' => $attributes['target_amount'],
            'is_completed' => true,
            'milestone_50_reached' => true,
            'milestone_100_reached' => true,
        ]);
    }

    /**
     * Indicate that the goal has reached 50% milestone.
     */
    public function halfwayComplete(): static
    {
        return $this->state(fn (array $attributes) => [
            'current_amount' => $attributes['target_amount'] * 0.5,
            'milestone_50_reached' => true,
            'milestone_100_reached' => false,
        ]);
    }

    /**
     * Indicate that the goal is just started (less than 10% progress).
     */
    public function justStarted(): static
    {
        return $this->state(fn (array $attributes) => [
            'current_amount' => $attributes['target_amount'] * 0.05,
            'milestone_50_reached' => false,
            'milestone_100_reached' => false,
        ]);
    }

    /**
     * Create an emergency fund goal.
     */
    public function emergencyFund(): static
    {
        return $this->state(fn (array $attributes) => [
            'name' => 'Emergency Fund',
            'goal_type' => 'emergency_fund',
            'target_amount' => $this->faker->randomFloat(2, 5000, 25000),
        ]);
    }

    /**
     * Create a retirement goal.
     */
    public function retirement(): static
    {
        return $this->state(fn (array $attributes) => [
            'name' => 'Retirement Savings',
            'goal_type' => 'retirement',
            'target_amount' => $this->faker->randomFloat(2, 50000, 500000),
        ]);
    }

    /**
     * Create a new house goal.
     */
    public function newHouse(): static
    {
        return $this->state(fn (array $attributes) => [
            'name' => 'New House Down Payment',
            'goal_type' => 'home_purchase',
            'target_amount' => $this->faker->randomFloat(2, 20000, 100000),
        ]);
    }
}
