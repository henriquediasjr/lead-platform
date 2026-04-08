<?php

namespace App\Http\Requests;

use App\Rules\NoOverlappingBooking;
use Illuminate\Foundation\Http\FormRequest;

class StoreBookingRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'title'        => ['required', 'string', 'max:255'],
            'description'  => ['nullable', 'string', 'max:2000'],
            'client_name'  => ['required', 'string', 'max:255'],
            'client_email' => ['required', 'email', 'max:255'],
            'start_at'     => ['required', 'date', 'after:now'],
            'end_at'       => ['required', 'date', 'after:start_at', new NoOverlappingBooking()],
        ];
    }

    public function messages(): array
    {
        return [
            'start_at.after' => 'The start time must be in the future.',
            'end_at.after'   => 'The end time must be after the start time.',
        ];
    }

    public function attributes(): array
    {
        return [
            'start_at'     => 'start time',
            'end_at'       => 'end time',
            'client_name'  => 'client name',
            'client_email' => 'client email',
        ];
    }
}
