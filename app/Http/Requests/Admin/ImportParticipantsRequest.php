<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class ImportParticipantsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('addParticipant', $this->route('event'));
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'file' => ['required', 'file', 'max:5120', 'extensions:xlsx,xls,csv', 'mimes:xlsx,xls,csv,txt'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'file.required' => 'Chagua faili la Excel au CSV.',
            'file.extensions' => 'Faili lazima liwe Excel (.xlsx, .xls) au CSV.',
            'file.mimes' => 'Faili lazima liwe Excel (.xlsx, .xls) au CSV.',
        ];
    }
}
