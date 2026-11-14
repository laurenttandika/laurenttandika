<?php

namespace App\Http\Requests\Admin;

use App\Http\Requests\Concerns\ParticipantDetailsRules;
use App\Models\Member;
use Illuminate\Foundation\Http\FormRequest;

class UpdateMemberRequest extends FormRequest
{
    use ParticipantDetailsRules;

    public function authorize(): bool
    {
        return $this->user()->can('update', $this->route('member'));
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
        /** @var Member $member */
        $member = $this->route('member');

        return [
            'full_name' => $this->nameRules(),
            'phone_number' => $this->phoneRules(required: false, ignoreMemberId: $member->id),
        ];
    }
}
