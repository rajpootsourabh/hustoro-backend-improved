<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;

class JobApplication extends BaseModel
{
    use HasFactory;

    protected $fillable = [
        'candidate_id',
        'job_post_id',
        'current_stage_id',
        'current_stage_name',
        'status',
        'source',
        'applied_at',
        'shortlisted_at',
        'rejected_at',
        'rejection_reason',
        'application_metadata',
        'created_by',
        'updated_by',
        'createdon',
        'modifiedon'
    ];

    protected $casts = [
        'applied_at' => 'datetime',
        'shortlisted_at' => 'datetime',
        'rejected_at' => 'datetime',
        'application_metadata' => 'array',
        'createdon' => 'datetime',
        'modifiedon' => 'datetime'
    ];

    // Relationships
    public function candidate()
    {
        return $this->belongsTo(Candidate::class);
    }

    public function jobPost()
    {
        return $this->belongsTo(JobPost::class);
    }

    public function currentStage()
    {
        return $this->belongsTo(CompanyStage::class, 'current_stage_id');
    }

    public function filledDocuments()
    {
        return $this->hasMany(FilledDocument::class);
    }

    public function stageHistory()
    {
        return $this->hasMany(ApplicationStageHistory::class);
    }

    public function interviews()
    {
        return $this->hasMany(Interview::class);
    }

    public function reviews()
    {
        return $this->hasMany(ApplicationReview::class);
    }

    public function comments()
    {
        return $this->hasMany(ApplicationComment::class);
    }

    public function communications()
    {
        return $this->hasMany(ApplicationCommunication::class);
    }

    // Scopes
    public function scopeActive($query)
    {
        return $query->where('status', 'active');
    }

    public function scopeRejected($query)
    {
        return $query->where('status', 'rejected');
    }

    public function scopeWithdrawn($query)
    {
        return $query->where('status', 'withdrawn');
    }

    public function scopeOnHold($query)
    {
        return $query->where('status', 'on_hold');
    }

    public function scopeByStage($query, $stageName)
    {
        return $query->where('current_stage_name', $stageName);
    }

    // Helper methods
    public function isActive()
    {
        return $this->status === 'active';
    }

    public function isRejected()
    {
        return $this->status === 'rejected';
    }

    public function isWithdrawn()
    {
        return $this->status === 'withdrawn';
    }

    public function canMoveToStage($stageId)
    {
        // Add logic to validate stage transitions
        return true;
    }
}
