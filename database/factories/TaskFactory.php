<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use App\Models\Category;
use App\Models\User;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Task>
 */
class TaskFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id'     => User::factory(),
            'category_id' => Category::factory(),
            'project'     => fake()->optional(0.7)->randomElement([
                'Todo App',
                'Portfolio',
                'Blog',
                'E-commerce',
                'Mobile App',
                'Client Project',
                'Personal Website',
            ]),
            'title'       => fake()->sentence(3),
            'description' => fake()->optional()->paragraph(),
            'deadline'    => fake()->optional()->dateTimeBetween('now', '+30 days'),
            'priority'    => fake()->randomElement(['low', 'medium', 'high']),
            'completed'   => fake()->boolean(30),
        ];
    }

    /**
     * Indicate that the task is completed.
     */
    public function completed(): static
    {
        return $this->state(fn (array $attributes) => [
            'completed' => true,
        ]);
    }

    /**
     * Indicate that the task is pending (not completed).
     */
    public function pending(): static
    {
        return $this->state(fn (array $attributes) => [
            'completed' => false,
        ]);
    }

    /**
     * Indicate that the task has high priority.
     */
    public function highPriority(): static
    {
        return $this->state(fn (array $attributes) => [
            'priority' => 'high',
        ]);
    }
}
