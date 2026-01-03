<?php

namespace App\Http\Resources\Api\V1\Candidate;

use App\Http\Resources\Api\V1\JobPost\JobApplicationResource;
use Illuminate\Http\Resources\Json\JsonResource;

class CandidateResource extends JsonResource
{
    public function toArray($request)
    {
        return [
            'id' => $this->id,
            'first_name' => $this->first_name,
            'last_name' => $this->last_name,
            'full_name' => $this->first_name . ' ' . $this->last_name,
            'email' => $this->email,
            'phone' => $this->phone,
            'current_designation' => $this->current_designation,
            'total_experience' => $this->total_experience,
            'current_ctc' => $this->current_ctc,
            'expected_ctc' => $this->expected_ctc,
            'notice_period' => $this->notice_period,
            'current_company' => $this->current_company,
            'country' => $this->country,
            'location' => $this->location,
            'education' => $this->education,
            'source' => $this->whenLoaded('source', function () {
                return [
                    'id' => $this->source->id,
                    'name' => $this->source->name,
                    'type' => $this->source->type,
                ];
            }),
            'profile_pic' => $this->profile_pic,
            'resume' => $this->resume,
            'status' => $this->status,
            'additional_info' => $this->additional_info,
            'social_profiles' => $this->social_profiles,
            'company_id' => $this->company_id,
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
            'applications' => JobApplicationResource::collection($this->whenLoaded('jobApplications')),
            'application_count' => $this->whenLoaded('jobApplications', function () {
                return $this->jobApplications->count();
            }),
        ];
    }
}