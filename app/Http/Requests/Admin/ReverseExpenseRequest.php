<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class ReverseExpenseRequest extends FormRequest
{
    /**
     * @var string
     */
    protected $errorBag = 'reversal';

    public function authorize(): bool
    {
        $expense = $this->route('expense');

        return ! $expense->isReversed() && $this->user()->can('manageExpenses', $expense->event);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'reason' => ['required', 'string', 'min:5', 'max:500'],
        ];
    }
}
