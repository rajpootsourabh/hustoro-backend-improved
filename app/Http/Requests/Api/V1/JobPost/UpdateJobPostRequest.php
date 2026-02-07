<?php

namespace App\Http\Requests\Api\V1\JobPost;

use Illuminate\Foundation\Http\FormRequest;

class UpdateJobPostRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $jobPostId = $this->route('id') ?? $this->route('job');

        return [
            'job_title' => ['sometimes', 'string', 'max:255'],
            'job_code' => ['sometimes', 'string', 'unique:job_posts,job_code,' . $jobPostId],
            'job_location' => ['sometimes', 'string', 'max:255'],
            'job_workplace' => ['sometimes', 'in:onsite,hybrid,remote'],
            'office_location' => ['nullable', 'string', 'max:255'],
            'description' => ['sometimes', 'string', 'min:50', 'max:500'],
            'department' => ['nullable', 'string', 'max:255'],
            'job_function' => ['nullable', 'string', 'max:255'],
            'employment_type' => ['nullable', 'string', 'max:255'],
            'experience_required' => ['nullable', 'string', 'max:255'],
            'education_required' => ['nullable', 'string', 'max:255'],
            'requirements' => ['nullable', 'string', 'max:500'],
            'benefits' => ['nullable', 'string', 'max:500'],
            'keywords' => ['nullable', 'string', 'max:500'],
            'min_salary' => ['nullable', 'numeric', 'min:0'],
            'max_salary' => ['nullable', 'numeric', 'min:0', 'gte:min_salary'],
            'currency' => ['nullable', 'string', 'size:3'],
            'show_on_career_page' => ['sometimes', 'boolean'],
            'force_update' => ['sometimes', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'job_code.unique' => 'This job code is already in use',
            'max_salary.gte' => 'Maximum salary must be greater than or equal to minimum salary',
            'description.min' => 'Job description must be at least 50 characters',
        ];
    }
}
