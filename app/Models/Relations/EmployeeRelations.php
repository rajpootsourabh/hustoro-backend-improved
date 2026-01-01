<?php

namespace App\Models\Relations;

use App\Models\Candidate;
use App\Models\CandidateApplicationComment;
use App\Models\CandidateApplicationCommunication;
use App\Models\CandidateApplicationLog;
use App\Models\CandidateApplicationReview;
use App\Models\Company;
use App\Models\Employee;
use App\Models\EmployeeCompensationDetail;
use App\Models\EmployeeEmergencyContact;
use App\Models\EmployeeExperienceDetail;
use App\Models\EmployeeJobDetail;
use App\Models\EmployeeLeaveBalance;
use App\Models\EmployeeLegalDocument;
use App\Models\EmployeePersonalDetail;
use App\Models\Event;
use App\Models\InterviewAssignment;
use App\Models\JobPost;
use App\Models\TimeOffRequest;
use App\Models\User;

trait EmployeeRelations
{
    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function company()
    {
        return $this->belongsTo(Company::class);
    }

    public function manager()
    {
        return $this->belongsTo(Employee::class, 'manager_id');
    }

    public function teamMembers()
    {
        return $this->hasMany(Employee::class, 'manager_id');
    }

    public function personalDetails()
    {
        return $this->hasOne(EmployeePersonalDetail::class);
    }

    public function jobDetails()
    {
        return $this->hasOne(EmployeeJobDetail::class);
    }

    public function compensationDetails()
    {
        return $this->hasOne(EmployeeCompensationDetail::class);
    }

    public function experienceDetails()
    {
        return $this->hasOne(EmployeeExperienceDetail::class);
    }

    public function emergencyContacts()
    {
        return $this->hasMany(EmployeeEmergencyContact::class);
    }

    public function legalDocuments()
    {
        return $this->hasMany(EmployeeLegalDocument::class);
    }

    public function leaveBalances()
    {
        return $this->hasMany(EmployeeLeaveBalance::class);
    }

    public function timeOffRequests()
    {
        return $this->hasMany(TimeOffRequest::class);
    }

    public function timeOffRequestsAsManager()
    {
        return $this->hasMany(TimeOffRequest::class, 'manager_id');
    }

    public function jobPosts()
    {
        return $this->hasMany(JobPost::class, 'posted_by');
    }

    public function interviewAssignments()
    {
        return $this->hasMany(InterviewAssignment::class, 'assigned_to');
    }

    public function assignedCandidates()
    {
        return $this->belongsToMany(Candidate::class, 'candidate_employee_assignments')
            ->withPivot('assigned_by', 'notes', 'assigned_at');
    }

    public function candidateApplicationComments()
    {
        return $this->hasMany(CandidateApplicationComment::class, 'commented_by');
    }

    public function candidateApplicationCommunications()
    {
        return $this->hasMany(CandidateApplicationCommunication::class, 'sent_by');
    }

    public function candidateApplicationLogs()
    {
        return $this->hasMany(CandidateApplicationLog::class, 'changed_by');
    }

    public function candidateApplicationReviews()
    {
        return $this->hasMany(CandidateApplicationReview::class, 'reviewed_by');
    }

    public function events()
    {
        return $this->hasMany(Event::class, 'created_by');
    }

    // ========== DYNAMIC MANAGER METHODS ==========

    /**
     * Check if employee has associates (for dynamic manager detection)
     */
    public function hasAssociates(): bool
    {
        return $this->teamMembers()->exists();
    }

    /**
     * Get all subordinates (direct and indirect)
     */
    public function getAllSubordinates(): \Illuminate\Database\Eloquent\Collection
    {
        $allSubordinates = collect();
        
        foreach ($this->teamMembers as $directReport) {
            $allSubordinates->push($directReport);
            $allSubordinates = $allSubordinates->merge($directReport->getAllSubordinates());
        }
        
        return $allSubordinates;
    }

    /**
     * Check if this employee is manager of another employee
     */
    public function isManagerOf(Employee $employee): bool
    {
        // Direct manager
        if ($employee->manager_id == $this->id) {
            return true;
        }

        // Check in hierarchy
        $allSubordinates = $this->getAllSubordinates();
        return $allSubordinates->contains('id', $employee->id);
    }

    /**
     * Get employees managed by this employee
     */
    public function getManagedEmployees()
    {
        if ($this->user && $this->user->isManager()) {
            return $this->teamMembers()->with('user.roles')->get();
        }

        return collect();
    }

    /**
     * Check if employee can assign candidate to another employee
     */
    public function canAssignCandidateTo(Employee $assignee): bool
    {
        $user = $this->user;

        if (!$user) {
            return false;
        }

        if ($user->isPlatformSuperAdmin()) {
            return true;
        }

        if ($user->isCompanyOwner()) {
            // Can assign to anyone in same company
            return $assignee->company_id == $this->company_id;
        }

        if ($user->isManager()) {
            // Can assign to self or team members
            return $assignee->id == $this->id || $this->teamMembers()->where('id', $assignee->id)->exists();
        }

        // Employee can only assign to themselves
        if ($user->isEmployee()) {
            return $assignee->id == $this->id;
        }

        return false;
    }

    // ========== ACCESS CONTROL METHODS ==========

    /**
     * Get accessible employees (based on role)
     */
    public function getAccessibleEmployees()
    {
        $user = $this->user;

        if (!$user) {
            return Employee::whereRaw('1 = 0'); // Empty result
        }

        if ($user->isPlatformSuperAdmin()) {
            return Employee::query();
        }

        $query = Employee::where('company_id', $this->company_id);

        if ($user->isCompanyOwner()) {
            return $query;
        }

        if ($user->isManager()) {
            // Manager can see themselves and their team
            $teamMemberIds = $this->teamMembers()->pluck('id');
            return $query->where(function($q) use ($teamMemberIds) {
                $q->where('id', $this->id)
                  ->orWhereIn('id', $teamMemberIds);
            });
        }

        // Employee can only see themselves
        return Employee::where('id', $this->id);
    }

    /**
     * Get accessible candidates (based on role)
     */
    public function getAccessibleCandidates()
    {
        $user = $this->user;

        if (!$user) {
            return Candidate::whereRaw('1 = 0'); // Empty result
        }

        if ($user->isPlatformSuperAdmin()) {
            return Candidate::query();
        }

        $query = Candidate::where('company_id', $this->company_id);

        if ($user->isCompanyOwner()) {
            return $query;
        }

        // Manager and Employee can only see assigned candidates
        if ($user->isManager() || $user->isEmployee()) {
            return $query->whereHas('assignedEmployees', function ($q) {
                $q->where('employee_id', $this->id);
            });
        }

        return Candidate::whereRaw('1 = 0'); // Empty result
    }

    /**
     * Get job posts accessible by this employee
     */
    public function getAccessibleJobPosts()
    {
        $user = $this->user;

        if (!$user) {
            return JobPost::whereRaw('1 = 0'); // Empty result
        }

        if ($user->isPlatformSuperAdmin()) {
            return JobPost::query();
        }

        $query = JobPost::where('company_id', $this->company_id);

        // Company owner and manager can see all job posts
        if ($user->isCompanyOwner() || $user->isManager()) {
            return $query;
        }

        // Employee can only see published job posts
        if ($user->isEmployee()) {
            return $query->where('status', 'published');
        }

        return JobPost::whereRaw('1 = 0'); // Empty result
    }

    /**
     * Get direct reports count
     */
    public function getDirectReportsCountAttribute(): int
    {
        return $this->teamMembers()->count();
    }

    /**
     * Get manager chain (hierarchy)
     */
    public function getManagerChain(): \Illuminate\Support\Collection
    {
        $chain = collect();
        $current = $this;

        while ($current->manager) {
            $chain->push($current->manager);
            $current = $current->manager;
        }

        return $chain;
    }
}