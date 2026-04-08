<?php

namespace App\Http\Resources;

use App\Models\Booking;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class BookingResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id'           => $this->id,
            'title'        => $this->title,
            'description'  => $this->description,
            'client'       => [
                'name'  => $this->client_name,
                'email' => $this->client_email,
            ],
            'schedule'     => [
                'start_at'             => $this->start_at->toIso8601String(),
                'end_at'               => $this->end_at->toIso8601String(),
                'start_formatted'      => $this->start_at->format('d/m/Y H:i'),
                'end_formatted'        => $this->end_at->format('d/m/Y H:i'),
                'duration_in_minutes'  => $this->duration_in_minutes,
            ],
            'status'       => [
                'value'      => $this->status,
                'label'      => $this->statusLabel(),
                'is_active'  => !$this->isCancelled(),
            ],
            'created_at'   => $this->created_at->toIso8601String(),
            'updated_at'   => $this->updated_at->toIso8601String(),
        ];
    }

    private function statusLabel(): string
    {
        return match ($this->status) {
            Booking::STATUS_PENDING   => 'Pending',
            Booking::STATUS_CONFIRMED => 'Confirmed',
            Booking::STATUS_CANCELLED => 'Cancelled',
            default                   => ucfirst($this->status),
        };
    }
}
