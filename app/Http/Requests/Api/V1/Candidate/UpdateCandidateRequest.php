<?php

namespace App\Http\Requests\Api\V1\Candidate;

use Illuminate\Foundation\Http\FormRequest;

class UpdateCandidateRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $candidateId = $this->route('id');

        return [
            'first_name' => ['sometimes', 'string', 'max:191'],
            'last_name' => ['sometimes', 'string', 'max:191'],
            'email' => ['sometimes', 'email', 'max:191', 'unique:candidates,email,' . $candidateId],
            'phone' => ['sometimes', 'string', 'max:20'],
            'current_designation' => ['nullable', 'string', 'max:191'],
            'total_experience' => ['nullable', 'numeric', 'between:0,99.9'],
            'current_ctc' => ['nullable', 'numeric', 'min:0'],
            'expected_ctc' => ['nullable', 'numeric', 'min:0'],
            'notice_period' => ['nullable', 'integer', 'min:0'],
            'current_company' => ['nullable', 'string', 'max:191'],
            'country' => ['nullable', 'string', 'max:191'],
            'location' => ['nullable', 'string', 'max:191'],
            'education' => ['nullable', 'string', 'max:191'],
            'source_id' => ['nullable', 'exists:recruitment_sources,id'],
            'profile_pic' => ['nullable', 'string', 'max:191'],
            'resume' => ['nullable', 'string', 'max:191'],
            'status' => ['sometimes', 'in:new,contacted,interview,offer,hired,rejected,on_hold'],
            'additional_info' => ['nullable', 'array'],
            'social_profiles' => ['nullable', 'array'],
        ];
    }
}