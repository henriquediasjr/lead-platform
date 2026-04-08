<?php

namespace Database\Factories;

use App\Models\Lead;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Lead>
 */
class LeadFactory extends Factory
{
    public function definition(): array
    {
        return [
            'name'         => fake()->name(),
            'email'        => fake()->unique()->safeEmail(),
            'project_type' => fake()->randomElement(['website', 'mobile app', 'api', 'ecommerce', 'dashboard', 'saas']),
            'budget'       => fake()->optional(0.8)->randomFloat(2, 500, 60000),
            'deadline'     => fake()->optional(0.7)->dateTimeBetween('+1 week', '+6 months')?->format('Y-m-d'),
            'description'  => fake()->optional(0.9)->paragraph(),
            'status'       => fake()->randomElement(Lead::statuses()),
            'score'        => fake()->randomElement(Lead::scores()),
        ];
    }

    public function cold(): static
    {
        return $this->state(['score' => Lead::SCORE_COLD]);
    }

    public function warm(): static
    {
        return $this->state(['score' => Lead::SCORE_WARM]);
    }

    public function hot(): static
    {
        return $this->state(['score' => Lead::SCORE_HOT]);
    }

    public function won(): static
    {
        return $this->state(['status' => Lead::STATUS_WON]);
    }

    public function lost(): static
    {
        return $this->state(['status' => Lead::STATUS_LOST]);
    }

    public function active(): static
    {
        return $this->state([
            'status' => fake()->randomElement([
                Lead::STATUS_NEW,
                Lead::STATUS_CONTACTED,
                Lead::STATUS_QUALIFIED,
                Lead::STATUS_PROPOSAL,
                Lead::STATUS_NEGOTIATION,
            ]),
        ]);
    }

    public function withHighBudget(): static
    {
        return $this->state(['budget' => fake()->randomFloat(2, 10000, 60000)]);
    }

    public function withUrgentDeadline(): static
    {
        return $this->state([
            'deadline' => now()->addDays(fake()->numberBetween(1, 14))->format('Y-m-d'),
        ]);
    }
}
