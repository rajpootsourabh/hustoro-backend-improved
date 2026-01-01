<?php

namespace App\Models;

use App\Models\Relations\CandidateRelations;
use App\Models\Scopes\CandidateScopes;
use Illuminate\Database\Eloquent\Factories\HasFactory;


class Candidate extends BaseModel
{
    use HasFactory, CandidateRelations, CandidateScopes;

    protected $fillable = [
        'company_id',
        'first_name',
        'last_name',
        'email',
        'phone',
        'current_designation',
        'total_experience',
        'current_ctc',
        'expected_ctc',
        'notice_period',
        'current_company',
        'country',
        'location',
        'education',
        'source_id',
        'profile_pic',
        'resume',
        'status',
    ];

    protected $casts = [
        'total_experience' => 'decimal:1',
        'current_ctc' => 'decimal:2',
        'expected_ctc' => 'decimal:2',
    ];

    // Add these methods to your existing User model:

    /**
     * Check if user is a candidate (has candidate role)
     */
    public function isCandidate(): bool
    {
        return $this->hasRole('candidate');
    }

    /**
     * Get candidate record for user (if exists)
     */
    public function candidate()
    {
        // Assuming candidates have a user_id field
        return $this->hasOne(Candidate::class);
    }

    /**
     * Can user access candidate profile (for candidate role)
     */
    public function canAccessCandidateProfile($candidateId): bool
    {
        // Platform super admin can access all
        if ($this->isPlatformSuperAdmin()) {
            return true;
        }

        // If user is a candidate, they can only access their own profile
        if ($this->isCandidate()) {
            $userCandidate = $this->candidate;
            return $userCandidate && $userCandidate->id == $candidateId;
        }

        // For other roles, use the existing canAccessCandidate method
        return $this->canAccessCandidate($candidateId);
    }

    /**
     * Can user manage candidate (edit/update)?
     */
    public function canManageCandidate($candidateId): bool
    {
        if (!$this->canAccessCandidate($candidateId)) {
            return false;
        }

        // Additional permission check for management
        $hasManagePermission = $this->hasPermission('candidates.manage') ||
            $this->hasPermission('interviews.assign');

        return $hasManagePermission ||
            $this->isCompanyOwner() ||
            $this->isHRManager() ||
            $this->isManager();
    }

    /**
     * Can user manage employee (edit/update)?
     */
    public function canManageEmployee($employeeId): bool
    {
        if (!$this->canAccessEmployee($employeeId)) {
            return false;
        }

        // Additional permission check for management
        $hasManagePermission = $this->hasPermission('employees.manage');

        return $hasManagePermission ||
            $this->isCompanyOwner() ||
            $this->isHRManager();
    }

    /**
     * Get accessible company IDs (for platform admin filtering)
     */
    public function getAccessibleCompanyIds()
    {
        if ($this->isPlatformSuperAdmin()) {
            // Return all company IDs
            return Company::pluck('id')->toArray();
        }

        // For company users, only their company
        return $this->company_id ? [$this->company_id] : [];
    }

    /**
     * Check if user can view platform-level data
     */
    public function canViewPlatformData(): bool
    {
        return $this->isPlatformSuperAdmin();
    }
    /**
     * Get full name attribute
     */
    public function getFullNameAttribute()
    {
        return trim("{$this->first_name} {$this->last_name}");
    }

    /**
     * Check if candidate is assigned to employee
     */
    public function isAssignedTo(Employee $employee): bool
    {
        return $this->assignedEmployees()->where('employee_id', $employee->id)->exists();
    }

    /**
     * Check if candidate can be accessed by employee
     */
    public function canBeAccessedBy(Employee $employee): bool
    {
        return $employee->canAccessCandidate($this);
    }

    /**
     * Get assigned employees with their roles
     */
    public function getAssignedEmployeesWithRoles()
    {
        return $this->assignedEmployees()->with(['user.roles'])->get();
    }

    /**
     * Scope: Candidates assigned to specific employee
     */
    public function scopeAssignedTo($query, $employeeId)
    {
        return $query->whereHas('assignedEmployees', function ($q) use ($employeeId) {
            $q->where('employee_id', $employeeId);
        });
    }

    /**
     * Scope: Candidates in company accessible by user
     */
    public function scopeAccessibleBy($query, User $user)
    {
        if ($user->isPlatformSuperAdmin()) {
            return $query;
        }

        $query->where('company_id', $user->company_id);

        if ($user->isCompanyOwner() || $user->isHRManager()) {
            return $query;
        }

        // For manager, interviewer, employee - only show assigned candidates
        if ($user->employee && ($user->isManager() || $user->isInterviewer() || $user->isEmployee())) {
            return $query->whereHas('assignedEmployees', function ($q) use ($user) {
                $q->where('employee_id', $user->employee->id);
            });
        }

        return $query->whereRaw('1 = 0'); // Empty result for unauthorized
    }
}
