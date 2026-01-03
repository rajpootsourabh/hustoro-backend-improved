<?php

namespace App\Http\Resources\Api\V1\JobPost;

use App\Http\Resources\Api\V1\Candidate\CandidateResource;
use Illuminate\Http\Resources\Json\JsonResource;

class JobApplicationResource extends JsonResource
{
    public function toArray($request)
    {
        return [
            'id' => $this->id,
            'candidate' => new CandidateResource($this->whenLoaded('candidate')),
            'job_post' => new JobPostResource($this->whenLoaded('jobPost')),
            'job_post_id' => $this->job_post_id,
            'current_stage_id' => $this->current_stage_id,
            'current_stage_name' => $this->current_stage_name,
            'status' => $this->status,
            'source' => $this->source,
            'applied_at' => $this->applied_at,
            'shortlisted_at' => $this->shortlisted_at,
            'rejected_at' => $this->rejected_at,
            'rejection_reason' => $this->rejection_reason,
            'application_metadata' => $this->application_metadata,
            'current_stage' => $this->whenLoaded('currentStage', function () {
                return [
                    'id' => $this->currentStage->id,
                    'name' => $this->currentStage->name,
                    'type' => $this->currentStage->type,
                    'order' => $this->currentStage->stage_order,
                ];
            }),
            'interviews' => $this->whenLoaded('interviews', function () {
                return $this->interviews->map(function ($interview) {
                    return [
                        'id' => $interview->id,
                        'scheduled_at' => $interview->scheduled_at,
                        'interview_type' => $interview->interview_type,
                        'status' => $interview->status,
                        'interviewer' => $interview->interviewer->first_name . ' ' . $interview->interviewer->last_name,
                        'completed_at' => $interview->completed_at,
                    ];
                });
            }),
            'reviews' => $this->whenLoaded('reviews', function () {
                return $this->reviews->map(function ($review) {
                    return [
                        'id' => $review->id,
                        'reviewed_by' => $review->reviewed_by,
                        'overall_rating' => $review->overall_rating,
                        'review_status' => $review->review_status,
                        'reviewed_at' => $review->reviewed_at,
                    ];
                });
            }),
            'comments' => $this->whenLoaded('comments', function () {
                return $this->comments->map(function ($comment) {
                    return [
                        'id' => $comment->id,
                        'comment' => $comment->comment,
                        'commented_by' => $comment->commentedBy->first_name . ' ' . $comment->commentedBy->last_name,
                        'created_at' => $comment->created_at,
                    ];
                });
            }),
            'created_by' => $this->created_by,
            'updated_by' => $this->updated_by,
            'createdon' => $this->createdon,
            'modifiedon' => $this->modifiedon,
        ];
    }
}