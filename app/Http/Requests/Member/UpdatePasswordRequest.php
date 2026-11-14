<?php

namespace App\Http\Requests\Member;

use App\Models\Member;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\Validator;

class UpdatePasswordRequest extends FormRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'current_password' => ['required', 'string', 'current_password:member'],
            'password' => ['required', 'confirmed', 'different:current_password', Password::min(8)],
        ];
    }

    /**
     * The new password may not be the default (first name in capitals).
     *
     * @return array<int, callable>
     */
    public function after(): array
    {
        return [
            function (Validator $validator) {
                /** @var Member $member */
                $member = $this->user('member');

                if (is_string($this->input('password')) && $member->isDefaultPassword($this->input('password'))) {
                    $validator->errors()->add('password', 'Usitumie jina lako kama nenosiri.');
                }
            },
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'current_password.current_password' => 'Nenosiri la sasa si sahihi.',
            'password.different' => 'Nenosiri jipya lazima liwe tofauti na la sasa.',
        ];
    }
}
