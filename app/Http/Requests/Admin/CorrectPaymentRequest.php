<?php

namespace App\Http\Requests\Admin;

use App\Http\Requests\Admin\Concerns\PaymentDetailsRules;
use Illuminate\Foundation\Http\FormRequest;

class CorrectPaymentRequest extends FormRequest
{
    use PaymentDetailsRules;

    /**
     * @var string
     */
    protected $errorBag = 'correction';

    public function authorize(): bool
    {
        return $this->user()->can('correct', $this->route('payment'));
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
        return [
            ...$this->paymentDetailsRules(),
            'reason' => ['required', 'string', 'min:5', 'max:500'],
        ];
    }
}
