<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;

class ApplicationReview extends BaseModel
{
    use HasFactory;

    protected $fillable = [
        'job_application_id', 'reviewed_by', 'stage_id',
        'review_status', 'overall_rating', 'skill_ratings',
        'strengths', 'weaknesses', 'recommendation',
        'is_hire_recommended', 'recommended_action',
        'evaluation_criteria', 'reviewed_at', 'review_metadata'
    ];

    protected $casts = [
        'reviewed_at' => 'datetime',
        'skill_ratings' => 'array',
        'evaluation_criteria' => 'array',
        'review_metadata' => 'array',
        'is_hire_recommended' => 'boolean'
    ];

    public function jobApplication()
    {
        return $this->belongsTo(JobApplication::class);
    }

    public function reviewedBy()
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    public function stage()
    {
        return $this->belongsTo(CompanyStage::class);
    }
}