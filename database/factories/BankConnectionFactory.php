<?php

namespace Database\Factories;

use App\Models\BankConnection;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\BankConnection>
 */
class BankConnectionFactory extends Factory
{
    /**
     * The name of the factory's corresponding model.
     *
     * @var string
     */
    protected $model = BankConnection::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'bank_name' => $this->faker->randomElement([
                'Chase Bank',
                'Bank of America',
                'Wells Fargo',
                'Citibank',
                'US Bank',
                'PNC Bank',
                'Capital One',
                'TD Bank',
                'HSBC',
                'American Express'
            ]),
            'account_id' => $this->faker->numerify('####-####-####-####'),
            'connection_status' => $this->faker->randomElement(BankConnection::STATUSES),
            'last_sync' => $this->faker->optional(0.8)->dateTimeBetween('-1 month', 'now'),
        ];
    }

    /**
     * Indicate that the bank connection is active.
     */
    public function active(): static
    {
        return $this->state(fn (array $attributes) => [
            'connection_status' => 'active',
            'last_sync' => $this->faker->dateTimeBetween('-1 week', 'now'),
        ]);
    }

    /**
     * Indicate that the bank connection is inactive.
     */
    public function inactive(): static
    {
        return $this->state(fn (array $attributes) => [
            'connection_status' => 'inactive',
            'last_sync' => $this->faker->optional(0.3)->dateTimeBetween('-1 month', '-1 week'),
        ]);
    }

    /**
     * Indicate that the bank connection has an error.
     */
    public function error(): static
    {
        return $this->state(fn (array $attributes) => [
            'connection_status' => 'error',
            'last_sync' => $this->faker->optional(0.5)->dateTimeBetween('-1 month', 'now'),
        ]);
    }
}
