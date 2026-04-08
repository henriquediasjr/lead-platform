<?php

namespace Database\Factories;

use App\Models\Booking;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Booking>
 */
class BookingFactory extends Factory
{
    public function definition(): array
    {
        $startAt = fake()->dateTimeBetween('+1 day', '+30 days');
        $endAt   = (clone $startAt)->modify('+' . fake()->numberBetween(1, 3) . ' hours');

        return [
            'title'        => fake()->sentence(4),
            'description'  => fake()->optional(0.7)->paragraph(),
            'client_name'  => fake()->name(),
            'client_email' => fake()->safeEmail(),
            'start_at'     => $startAt->format('Y-m-d H:i:s'),
            'end_at'       => $endAt->format('Y-m-d H:i:s'),
            'status'       => Booking::STATUS_PENDING,
        ];
    }

    public function confirmed(): static
    {
        return $this->state(['status' => Booking::STATUS_CONFIRMED]);
    }

    public function cancelled(): static
    {
        return $this->state(['status' => Booking::STATUS_CANCELLED]);
    }

    public function startingAt(string $startAt, string $endAt): static
    {
        return $this->state([
            'start_at' => $startAt,
            'end_at'   => $endAt,
        ]);
    }
}
