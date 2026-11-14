<?php

namespace App\Http\Requests\Admin;

use App\Http\Requests\Admin\Concerns\PaymentDetailsRules;
use Illuminate\Foundation\Http\FormRequest;

class StorePaymentRequest extends FormRequest
{
    use PaymentDetailsRules;

    public function authorize(): bool
    {
        return $this->user()->can('recordPayment', $this->route('participant'));
    }

    protected function prepareForValidation(): void
    {
        $this->preparePaymentDetails();
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return $this->paymentDetailsRules();
    }
}
