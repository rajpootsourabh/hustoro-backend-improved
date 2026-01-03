<?php

namespace App\Http\Requests\Api\V1\Company;

use Illuminate\Foundation\Http\FormRequest;

class UpdateStageRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name' => ['sometimes', 'string', 'max:255'],
            'type' => ['sometimes', 'in:hiring,onboarding,offboarding'],
            'stage_order' => ['sometimes', 'integer', 'min:0'],
            'description' => ['nullable', 'string', 'max:500'],
            'is_active' => ['sometimes', 'boolean'],
            'documents' => ['sometimes', 'array'],
            'documents.*.document_code' => ['required_with:documents', 'string', 'exists:documents,code'],
            'documents.*.is_required' => ['required_with:documents', 'boolean'],
            'documents.*.document_order' => ['required_with:documents', 'integer', 'min:0'],
        ];
    }
}