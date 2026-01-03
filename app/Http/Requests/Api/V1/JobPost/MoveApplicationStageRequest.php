<?php

namespace App\Http\Requests\Api\V1\JobPost;

use Illuminate\Foundation\Http\FormRequest;

class MoveApplicationStageRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'stage_id' => ['required', 'exists:company_stages,id'],
            'notes' => ['nullable', 'string', 'max:500'],
            'notify_candidate' => ['sometimes', 'boolean'],
            'notification_message' => ['nullable', 'string', 'max:500'],
            'schedule_interview' => ['sometimes', 'boolean'],
            'interview_details' => ['required_if:schedule_interview,true', 'array'],
            'interview_details.scheduled_at' => ['required_if:schedule_interview,true', 'date', 'after:now'],
            'interview_details.interviewer_id' => ['required_if:schedule_interview,true', 'exists:users,id'],
            'interview_details.duration_minutes' => ['required_if:schedule_interview,true', 'integer', 'min:15', 'max:240'],
        ];
    }

    public function messages(): array
    {
        return [
            'stage_id.required' => 'Target stage is required',
            'stage_id.exists' => 'Selected stage does not exist',
            'interview_details.scheduled_at.required_if' => 'Interview time is required when scheduling',
            'interview_details.scheduled_at.after' => 'Interview must be scheduled in the future',
            'interview_details.interviewer_id.required_if' => 'Interviewer is required when scheduling',
            'interview_details.duration_minutes.min' => 'Interview must be at least 15 minutes',
            'interview_details.duration_minutes.max' => 'Interview cannot exceed 4 hours',
        ];
    }
}