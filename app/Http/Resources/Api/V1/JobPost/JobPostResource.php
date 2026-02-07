<?php

namespace App\Http\Resources\Api\V1\JobPost;

use Illuminate\Http\Resources\Json\JsonResource;

class JobPostResource extends JsonResource
{
    public function toArray($request)
    {
        return [
            'id' => $this->id,
            'job_title' => $this->job_title,
            'job_code' => $this->job_code,
            'job_location' => $this->job_location,
            'job_workplace' => $this->job_workplace,
            'office_location' => $this->office_location,
            'description' => $this->description,
            'department' => $this->department,
            'job_function' => $this->job_function,
            'employment_type' => $this->employment_type,
            'experience_required' => $this->experience_required,
            'education_required' => $this->education_required,
            'requirements' => $this->requirements,
            'benefits' => $this->benefits,
            'keywords' => $this->keywords,
            'min_salary' => $this->min_salary,
            'max_salary' => $this->max_salary,
            'currency' => $this->currency,
            'show_on_career_page' => $this->show_on_career_page,
            'status' => $this->status,
            'published_at' => $this->published_at,
            'company_id' => $this->company_id,
            'posted_by' => $this->whenLoaded('postedBy', function () {
                return [
                    'id' => $this->postedBy->id,
                    'name' => $this->postedBy->first_name . ' ' . $this->postedBy->last_name,
                    'email' => $this->postedBy->email,
                ];
            }),
            'created_at' => $this->createdon,
            'updated_at' => $this->modifiedon,
            // 'application_count' => $this->when(isset($this->application_count), function () {
            //     return $this->application_count;
            // }, function () {
            //     return $this->whenLoaded('jobApplications', fn() => $this->jobApplications->count());
            // }),
        ];
    }
}
