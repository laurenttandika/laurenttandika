<?php

namespace App\Http\Requests\Admin\Concerns;

use App\Enums\PaymentMethod;
use Illuminate\Validation\Rule;

trait PaymentDetailsRules
{
    protected function preparePaymentDetails(): void
    {
        if (is_string($this->input('amount'))) {
            $this->merge(['amount' => str_replace([',', ' ', 'TZS', 'tzs'], '', $this->input('amount'))]);
        }
    }

    /**
     * @return array<string, mixed>
     */
    protected function paymentDetailsRules(): array
    {
        return [
            'uuid' => ['required', 'uuid'],
            'amount' => ['required', 'integer', 'min:1', 'max:100000000'],
            'payment_method' => ['required', Rule::enum(PaymentMethod::class)],
            'payment_date' => ['required', 'date', 'after_or_equal:2020-01-01', 'before_or_equal:today'],
            'payment_reference' => ['nullable', 'string', 'max:100'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ];
    }

    /**
     * @return array{uuid: string, amount: int, payment_method: string, payment_date: string, payment_reference: ?string, notes: ?string}
     */
    public function paymentData(): array
    {
        return [
            'uuid' => (string) $this->validated('uuid'),
            'amount' => (int) $this->validated('amount'),
            'payment_method' => (string) $this->validated('payment_method'),
            'payment_date' => (string) $this->validated('payment_date'),
            'payment_reference' => $this->validated('payment_reference'),
            'notes' => $this->validated('notes'),
        ];
    }
}
