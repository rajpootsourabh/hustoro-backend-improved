<?php

namespace App\Models\Relations;

use App\Models\CandidateApplication;
use App\Models\CandidateEmployeeAssignment;
use App\Models\Company;
use App\Models\Employee;
use App\Models\InterviewAssignment;
use App\Models\JobPost;
use App\Models\Source;

trait CandidateRelations
{
    public function company()
    {
        return $this->belongsTo(Company::class);
    }

    public function source()
    {
        return $this->belongsTo(Source::class);
    }

    public function applications()
    {
        return $this->hasMany(CandidateApplication::class);
    }

    public function assignedEmployees()
    {
        return $this->belongsToMany(Employee::class, 'candidate_employee_assignments')
            ->withTimestamps();
    }

    /**
     * Get employee assignments with details
     */
    public function candidateEmployeeAssignments()
    {
        return $this->hasMany(CandidateEmployeeAssignment::class);
    }

    /**
     * Get interview assignments for candidate
     */
    public function interviewAssignments()
    {
        return $this->hasManyThrough(
            InterviewAssignment::class,
            CandidateApplication::class,
            'candidate_id',
            'candidate_application_id'
        );
    }

    /**
     * Get active applications
     */
    public function activeApplications()
    {
        return $this->applications()->where('status', 'active');
    }

    /**
     * Get hired applications
     */
    public function hiredApplications()
    {
        return $this->applications()->where('current_stage', 'hired');
    }

    /**
     * Get job posts applied to
     */
    public function appliedJobPosts()
    {
        return $this->hasManyThrough(
            JobPost::class,
            CandidateApplication::class,
            'candidate_id',
            'id',
            'id',
            'job_post_id'
        );
    }
}
