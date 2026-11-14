<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class UpdateSettingsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('manage-settings');
    }

    protected function prepareForValidation(): void
    {
        if (is_string($this->input('contribution_amount'))) {
            $this->merge(['contribution_amount' => str_replace([',', ' '], '', $this->input('contribution_amount'))]);
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'app_name' => ['required', 'string', 'max:100'],
            'contribution_amount' => ['required', 'integer', 'min:0', 'max:100000000'],
            'apply_to_existing' => ['nullable', 'boolean'],
            'registration_open' => ['nullable', 'boolean'],
            'participant_editing_enabled' => ['nullable', 'boolean'],
            'public_contributions_visible' => ['nullable', 'boolean'],
            'trip_date' => ['nullable', 'date'],
            'retention_deadline' => ['nullable', 'date', 'after_or_equal:trip_date'],
            'privacy_notice' => ['required', 'string', 'max:3000'],
        ];
    }
}
