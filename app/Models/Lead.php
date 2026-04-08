<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use App\Filters\QueryFilter;

class Lead extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'email',
        'project_type',
        'budget',
        'deadline',
        'description',
        'status',
        'score',
    ];

    protected $casts = [
        'budget'   => 'decimal:2',
        'deadline' => 'date',
    ];

    const STATUS_NEW         = 'new';
    const STATUS_CONTACTED   = 'contacted';
    const STATUS_QUALIFIED   = 'qualified';
    const STATUS_PROPOSAL    = 'proposal';
    const STATUS_NEGOTIATION = 'negotiation';
    const STATUS_WON         = 'won';
    const STATUS_LOST        = 'lost';

    const SCORE_COLD = 'cold';
    const SCORE_WARM = 'warm';
    const SCORE_HOT  = 'hot';

    public static function statuses(): array
    {
        return [
            self::STATUS_NEW,
            self::STATUS_CONTACTED,
            self::STATUS_QUALIFIED,
            self::STATUS_PROPOSAL,
            self::STATUS_NEGOTIATION,
            self::STATUS_WON,
            self::STATUS_LOST,
        ];
    }

    public static function scores(): array
    {
        return [
            self::SCORE_COLD,
            self::SCORE_WARM,
            self::SCORE_HOT,
        ];
    }

    public function isWon(): bool
    {
        return $this->status === self::STATUS_WON;
    }

    public function isLost(): bool
    {
        return $this->status === self::STATUS_LOST;
    }

    public function isHot(): bool
    {
        return $this->score === self::SCORE_HOT;
    }

    public function scopeFilter($query, QueryFilter $filter): \Illuminate\Database\Eloquent\Builder
    {
        return $filter->apply($query);
    }

    public function scopeByStatus($query, string $status): \Illuminate\Database\Eloquent\Builder
    {
        return $query->where('status', $status);
    }

    public function scopeByScore($query, string $score): \Illuminate\Database\Eloquent\Builder
    {
        return $query->where('score', $score);
    }

    public function scopeActive($query): \Illuminate\Database\Eloquent\Builder
    {
        return $query->whereNotIn('status', [self::STATUS_WON, self::STATUS_LOST]);
    }
}
