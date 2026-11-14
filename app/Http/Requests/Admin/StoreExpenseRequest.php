<?php

namespace App\Http\Requests\Admin;

use App\Http\Requests\Concerns\ParticipantDetailsRules;
use Illuminate\Foundation\Http\FormRequest;

class StoreExpenseRequest extends FormRequest
{
    use ParticipantDetailsRules;

    public function authorize(): bool
    {
        return $this->user()->can('manageExpenses', $this->route('event'));
    }

    protected function prepareForValidation(): void
    {
        $this->prepareParticipantDetails();
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'uuid' => ['required', 'uuid'],
            'amount' => ['required', 'integer', 'min:1', 'max:1000000000'],
            'spent_on' => ['required', 'date', 'after_or_equal:2020-01-01', 'before_or_equal:today'],
            'description' => ['required', 'string', 'max:200'],
            'reference' => ['nullable', 'string', 'max:100'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ];
    }
}
