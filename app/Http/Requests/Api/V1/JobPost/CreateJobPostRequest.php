<?php

namespace App\Http\Requests\Api\V1\JobPost;

use Illuminate\Foundation\Http\FormRequest;

class CreateJobPostRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'job_title' => ['required', 'string', 'max:255'],
            'job_code' => ['nullable', 'string', 'unique:job_posts,job_code'],
            'job_location' => ['required', 'string', 'max:255'],
            'job_workplace' => ['required', 'in:onsite,hybrid,remote'],
            'office_location' => ['nullable', 'string', 'max:255'],
            'description' => ['required', 'string', 'min:50', 'max:500'],
            'department' => ['nullable', 'string', 'max:255'],
            'job_function' => ['required', 'string', 'max:255'],
            'employment_type' => ['nullable', 'string', 'max:255'],
            'experience_required' => ['nullable', 'string', 'max:255'],
            'education_required' => ['nullable', 'string', 'max:255'],
            'requirements' => ['nullable', 'string','max:500'],
            'benefits' => ['nullable', 'string','max:500'],
            'keywords' => ['nullable', 'string', 'max:500'],
            'min_salary' => ['nullable', 'numeric', 'min:0'],
            'max_salary' => ['nullable', 'numeric', 'min:0', 'gte:min_salary'],
            'currency' => ['nullable', 'string', 'size:3'],
            'show_on_career_page' => ['nullable', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'job_title.required' => 'Job title is required',
            'job_location.required' => 'Job location is required',
            'job_workplace.required' => 'Workplace type is required',
            'description.required' => 'Job description is required',
            'description.min' => 'Job description must be at least 50 characters',
            'max_salary.gte' => 'Maximum salary must be greater than or equal to minimum salary',
        ];
    }
}
