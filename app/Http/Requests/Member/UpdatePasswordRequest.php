<?php

namespace App\Http\Requests\Member;

use App\Http\Requests\Concerns\ParticipantDetailsRules;
use App\Models\Member;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

/**
 * Voluntary password change from the account settings.
 */
class UpdatePasswordRequest extends FormRequest
{
    use ParticipantDetailsRules;

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'current_password' => ['required', 'string', 'current_password:member'],
            'password' => [...$this->memberPasswordRules(required: true), 'confirmed', 'different:current_password'],
        ];
    }

    /**
     * The new password may not be the shared default or the first name.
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
                    $validator->errors()->add('password', 'Chagua nenosiri lako binafsi, si '.Member::DEFAULT_PASSWORD.' wala jina lako.');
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
            'password.min' => 'Nenosiri liwe na angalau herufi :min.',
            'password.confirmed' => 'Manenosiri hayafanani.',
        ];
    }
}
