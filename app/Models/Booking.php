<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Booking extends Model
{
    use HasFactory;

    protected $fillable = [
        'title',
        'description',
        'client_name',
        'client_email',
        'start_at',
        'end_at',
        'status',
    ];

    protected $casts = [
        'start_at' => 'datetime',
        'end_at'   => 'datetime',
    ];

    const STATUS_PENDING   = 'pending';
    const STATUS_CONFIRMED = 'confirmed';
    const STATUS_CANCELLED = 'cancelled';

    /**
     * Returns bookings that overlap with the given time range.
     * Overlap condition: existing.start_at < new.end_at AND existing.end_at > new.start_at
     */
    public function scopeOverlapping(Builder $query, string $startAt, string $endAt, ?int $excludeId = null): Builder
    {
        return $query
            ->where('status', '!=', self::STATUS_CANCELLED)
            ->where('start_at', '<', $endAt)
            ->where('end_at', '>', $startAt)
            ->when($excludeId, fn ($q) => $q->where('id', '!=', $excludeId));
    }

    public function scopeUpcoming(Builder $query): Builder
    {
        return $query->where('start_at', '>', now())->orderBy('start_at');
    }

    public function scopeByStatus(Builder $query, string $status): Builder
    {
        return $query->where('status', $status);
    }

    public function isConfirmed(): bool
    {
        return $this->status === self::STATUS_CONFIRMED;
    }

    public function isCancelled(): bool
    {
        return $this->status === self::STATUS_CANCELLED;
    }

    public function getDurationInMinutesAttribute(): int
    {
        return (int) $this->start_at->diffInMinutes($this->end_at);
    }
}
