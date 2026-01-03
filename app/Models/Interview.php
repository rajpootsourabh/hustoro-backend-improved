<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;

class Interview extends BaseModel
{
    use HasFactory;

    protected $fillable = [
        'job_application_id', 'stage_id', 'interviewer_id',
        'scheduled_by', 'interview_round', 'title', 'description',
        'scheduled_at', 'duration_minutes', 'interview_type',
        'meeting_link', 'location', 'status', 'notes', 'feedback',
        'completed_at', 'rating', 'recommended_for_next_round',
        'evaluation_criteria', 'interview_metadata'
    ];

    protected $casts = [
        'scheduled_at' => 'datetime',
        'completed_at' => 'datetime',
        'feedback' => 'array',
        'evaluation_criteria' => 'array',
        'interview_metadata' => 'array',
        'recommended_for_next_round' => 'boolean'
    ];

    public function jobApplication()
    {
        return $this->belongsTo(JobApplication::class);
    }

    public function stage()
    {
        return $this->belongsTo(CompanyStage::class);
    }

    public function interviewer()
    {
        return $this->belongsTo(User::class, 'interviewer_id');
    }

    public function scheduledBy()
    {
        return $this->belongsTo(User::class, 'scheduled_by');
    }
}