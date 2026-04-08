<?php

namespace App\Http\Requests;

use App\Models\Lead;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreLeadRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name'         => ['required', 'string', 'max:255'],
            'email'        => ['required', 'email', 'max:255'],
            'project_type' => ['required', 'string', 'max:255'],
            'budget'       => ['nullable', 'numeric', 'min:0'],
            'deadline'     => ['nullable', 'date', 'after_or_equal:today'],
            'description'  => ['nullable', 'string', 'max:5000'],
            'status'       => ['sometimes', Rule::in(Lead::statuses())],
            'score'        => ['sometimes', Rule::in(Lead::scores())],
        ];
    }

    public function messages(): array
    {
        return [
            'email.email'             => 'Please provide a valid e-mail address.',
            'deadline.after_or_equal' => 'The deadline must be today or a future date.',
            'status.in'               => 'Invalid status value.',
            'score.in'                => 'Invalid score value.',
        ];
    }

    public function attributes(): array
    {
        return [
            'project_type' => 'project type',
        ];
    }
}
