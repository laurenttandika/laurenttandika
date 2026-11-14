<?php

namespace App\Http\Requests\Member;

use App\Support\PhoneNumber;
use Illuminate\Foundation\Http\FormRequest;

class LoginRequest extends FormRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'phone_number' => ['required', 'string', 'max:20'],
            'password' => ['required', 'string', 'max:255'],
            'tukio' => ['nullable', 'string', 'max:120'],
        ];
    }

    public function normalizedPhoneNumber(): ?string
    {
        return PhoneNumber::normalize($this->validated('phone_number'));
    }
}
