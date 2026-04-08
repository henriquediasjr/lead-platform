<?php

namespace App\Rules;

use App\Models\Booking;
use Closure;
use Illuminate\Contracts\Validation\DataAwareRule;
use Illuminate\Contracts\Validation\ValidationRule;

class NoOverlappingBooking implements ValidationRule, DataAwareRule
{
    private array $data = [];

    public function __construct(private readonly ?int $excludeId = null) {}

    public function setData(array $data): static
    {
        $this->data = $data;

        return $this;
    }

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $startAt = $this->data['start_at'] ?? null;
        $endAt   = $this->data['end_at']   ?? null;

        if (!$startAt || !$endAt) {
            return; // let required/date rules handle missing values
        }

        $conflict = Booking::overlapping($startAt, $endAt, $this->excludeId)->exists();

        if ($conflict) {
            $fail('This time slot is already booked. Please choose a different time.');
        }
    }
}
