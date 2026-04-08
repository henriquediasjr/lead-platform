<?php

namespace App\Services;

use App\Models\Lead;
use Illuminate\Support\Carbon;

class LeadScoringService
{
    // Budget thresholds (in base currency unit)
    private const BUDGET_HOT  = 10000;
    private const BUDGET_WARM = 3000;

    // Deadline urgency thresholds (in days)
    private const DEADLINE_HOT  = 14;
    private const DEADLINE_WARM = 30;

    // Point weights
    private const WEIGHT_BUDGET   = 2;
    private const WEIGHT_DEADLINE = 3;

    /**
     * Calculate and return the score for a lead without persisting it.
     */
    public function calculate(Lead $lead): string
    {
        $points = $this->budgetPoints($lead) + $this->deadlinePoints($lead);

        return match (true) {
            $points >= 4 => Lead::SCORE_HOT,
            $points >= 2 => Lead::SCORE_WARM,
            default      => Lead::SCORE_COLD,
        };
    }

    /**
     * Calculate the score and persist it on the lead model.
     */
    public function score(Lead $lead): Lead
    {
        $lead->score = $this->calculate($lead);
        $lead->save();

        return $lead;
    }

    // -------------------------------------------------------------------------
    // Private helpers
    // -------------------------------------------------------------------------

    private function budgetPoints(Lead $lead): int
    {
        if (is_null($lead->budget)) {
            return 0;
        }

        return match (true) {
            $lead->budget >= self::BUDGET_HOT  => self::WEIGHT_BUDGET * 2,
            $lead->budget >= self::BUDGET_WARM => self::WEIGHT_BUDGET,
            default                            => 0,
        };
    }

    private function deadlinePoints(Lead $lead): int
    {
        if (is_null($lead->deadline)) {
            return 0;
        }

        $daysUntil = (int) Carbon::today()->diffInDays($lead->deadline, absolute: false);

        if ($daysUntil < 0) {
            return 0; // deadline already passed
        }

        return match (true) {
            $daysUntil <= self::DEADLINE_HOT  => self::WEIGHT_DEADLINE * 2,
            $daysUntil <= self::DEADLINE_WARM => self::WEIGHT_DEADLINE,
            default                           => 0,
        };
    }
}
