<?php

namespace App\Http\Requests\Api\V1\Auth;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\Password;

class RegisterRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'company_name' => 'required|string|max:191|unique:companies,name',
            'company_website' => 'required|string|url|max:191',
            'phone_number' => 'required|string|max:50',
            'evaluating_website' => 'required|string|max:500',
            'email' => 'required|email|max:191|unique:users,email',
            'password' => [
                'required',
                'string',
                'confirmed',
                Password::min(8)
                    ->letters()
                    ->mixedCase()
                    ->numbers()
                    ->symbols()
            ],
            'first_name' => 'required|string|max:191',
            'last_name' => 'required|string|max:191',

            // Stage configuration (matching your exact frontend structure)
            'stage_type' => ['nullable', 'in:default,custom'],
            'stages' => ['required_if:stage_type,custom', 'array', 'min:1'],
            'stages.*.name' => ['required_with:stages', 'string', 'max:255'],
            'stages.*.type' => ['required_with:stages', 'in:hiring,onboarding,offboarding'],
            'stages.*.order' => ['required_with:stages', 'integer', 'min:1'],
            'stages.*.documents' => ['sometimes', 'array'],
            'stages.*.documents.*.code' => ['required_with:stages.*.documents', 'string'],
            'stages.*.documents.*.isRequired' => ['required_with:stages.*.documents', 'boolean'],
            'stages.*.documents.*.order' => ['required_with:stages.*.documents', 'integer', 'min:1'],
        ];
    }

    public function messages(): array
    {
        return [
            'company_name.unique' => 'A company with this name already exists.',
            'email.unique' => 'This email address is already registered.',
            'stages.required_if' => 'Custom stages are required when stage_type is custom',
            'stages.*.name.required_with' => 'Each stage must have a name',
            'stages.*.documents.*.code.required_with' => 'Each document must have a code',
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'company_name' => $this->companyName ?? $this->company_name,
            'company_website' => $this->companyWebsite ?? $this->company_website,
            'phone_number' => $this->phoneNumber ?? $this->phone_number,
            'evaluating_website' => $this->evaluatingWebsite ?? $this->evaluating_website,
            'first_name' => $this->firstName ?? $this->first_name,
            'last_name' => $this->lastName ?? $this->last_name,
        ]);
    }
}
