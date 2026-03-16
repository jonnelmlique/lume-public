<?php

namespace Database\Factories;

use App\Models\Transaction;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Transaction>
 */
class TransactionFactory extends Factory
{
    /**
     * The name of the factory's corresponding model.
     *
     * @var string
     */
    protected $model = Transaction::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'amount' => $this->faker->randomFloat(2, 1, 10000), // Amount between 1 and 10,000
            'category' => $this->faker->randomElement(Transaction::CATEGORIES),
            'description' => $this->faker->sentence(3),
            'transaction_date' => $this->faker->dateTimeBetween('-1 year', 'now'),
            'currency' => 'USD',
        ];
    }

    /**
     * Create a spending transaction
     *
     * @return static
     */
    public function spending(): static
    {
        return $this->state(fn (array $attributes) => [
            'category' => 'spending',
        ]);
    }

    /**
     * Create a savings transaction
     *
     * @return static
     */
    public function savings(): static
    {
        return $this->state(fn (array $attributes) => [
            'category' => 'savings',
        ]);
    }

    /**
     * Create an investment transaction
     *
     * @return static
     */
    public function investment(): static
    {
        return $this->state(fn (array $attributes) => [
            'category' => 'investment',
        ]);
    }

    /**
     * Create a transaction with a specific amount
     *
     * @param float $amount
     * @return static
     */
    public function withAmount(float $amount): static
    {
        return $this->state(fn (array $attributes) => [
            'amount' => $amount,
        ]);
    }

    /**
     * Create a transaction for a specific user
     *
     * @param int $userId
     * @return static
     */
    public function forUser(int $userId): static
    {
        return $this->state(fn (array $attributes) => [
            'user_id' => $userId,
        ]);
    }
}
