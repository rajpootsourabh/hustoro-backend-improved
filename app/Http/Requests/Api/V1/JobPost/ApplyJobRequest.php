<?php

namespace App\Http\Requests\Api\V1\JobPost;

use Illuminate\Foundation\Http\FormRequest;

class ApplyJobRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            // Candidate details
            'first_name' => ['required', 'string', 'max:191'],
            'last_name' => ['required', 'string', 'max:191'],
            'email' => ['required', 'email', 'max:191'],
            'phone' => ['required', 'string', 'max:191'],
            'current_designation' => ['nullable', 'string', 'max:191'],
            'total_experience' => ['nullable', 'numeric', 'min:0', 'max:99.9'],
            'current_ctc' => ['nullable', 'numeric', 'min:0'],
            'expected_ctc' => ['nullable', 'numeric', 'min:0'],
            'notice_period' => ['nullable', 'integer', 'min:0'],
            'country' => ['nullable', 'string', 'max:191'],
            'location' => ['nullable', 'string', 'max:191'],
            'education' => ['nullable', 'string', 'max:191'],
            'resume' => ['nullable', 'string', 'max:191'],
            'profile_pic' => ['nullable', 'string', 'max:191'],
            'additional_info' => ['nullable', 'array'],
            'social_profiles' => ['nullable', 'array'],

            // Application details
            'source' => ['nullable', 'string', 'in:career_site,job_board,referral,recruiter,social_media,other'],
        ];
    }

    public function messages(): array
    {
        return [
            'first_name.required' => 'First name is required',
            'last_name.required' => 'Last name is required',
            'email.required' => 'Email is required',
            'email.email' => 'Valid email is required',
            'phone.required' => 'Phone number is required',
            'source.in' => 'Invalid source provided',
        ];
    }
}
