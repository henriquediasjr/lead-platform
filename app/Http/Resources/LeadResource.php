<?php

namespace App\Http\Resources;

use App\Models\Lead;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class LeadResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id'           => $this->id,
            'name'         => $this->name,
            'email'        => $this->email,
            'project_type' => $this->project_type,
            'budget'       => [
                'raw'       => $this->budget ? (float) $this->budget : null,
                'formatted' => $this->budget
                    ? '$' . number_format((float) $this->budget, 2)
                    : null,
            ],
            'deadline'     => [
                'date'       => $this->deadline?->toDateString(),
                'formatted'  => $this->deadline?->format('d/m/Y'),
                'days_until' => $this->deadline
                    ? (int) now()->startOfDay()->diffInDays($this->deadline, absolute: false)
                    : null,
            ],
            'description'  => $this->description,
            'status'       => [
                'value' => $this->status,
                'label' => $this->statusLabel(),
                'is_closed' => in_array($this->status, [Lead::STATUS_WON, Lead::STATUS_LOST]),
            ],
            'score'        => [
                'value' => $this->score,
                'label' => $this->scoreLabel(),
                'icon'  => $this->scoreIcon(),
            ],
            'created_at'   => $this->created_at->toIso8601String(),
            'updated_at'   => $this->updated_at->toIso8601String(),
        ];
    }

    private function statusLabel(): string
    {
        return match ($this->status) {
            Lead::STATUS_NEW         => 'New',
            Lead::STATUS_CONTACTED   => 'Contacted',
            Lead::STATUS_QUALIFIED   => 'Qualified',
            Lead::STATUS_PROPOSAL    => 'Proposal Sent',
            Lead::STATUS_NEGOTIATION => 'In Negotiation',
            Lead::STATUS_WON         => 'Won',
            Lead::STATUS_LOST        => 'Lost',
            default                  => ucfirst($this->status),
        };
    }

    private function scoreLabel(): string
    {
        return match ($this->score) {
            Lead::SCORE_COLD => 'Cold',
            Lead::SCORE_WARM => 'Warm',
            Lead::SCORE_HOT  => 'Hot',
            default          => ucfirst($this->score),
        };
    }

    private function scoreIcon(): string
    {
        return match ($this->score) {
            Lead::SCORE_COLD => '🔵',
            Lead::SCORE_WARM => '🟡',
            Lead::SCORE_HOT  => '🔴',
            default          => '⚪',
        };
    }
}
