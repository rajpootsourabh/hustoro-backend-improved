<?php

namespace App\Models\Relations;

use App\Models\Candidate;
use App\Models\Company;
use App\Models\Employee;
use App\Models\PasswordHistory;
use App\Models\Permission;
use App\Models\Role;
use App\Models\Todo;
use App\Models\User;
use App\Models\UserSecurityLog;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;

trait UserRelations
{
    public function company()
    {
        return $this->belongsTo(Company::class);
    }

    public function roles()
    {
        return $this->belongsToMany(Role::class, 'user_roles')
            ->withPivot('assigned_by', 'assigned_at')
            ->withTimestamps();
    }

    public function employee()
    {
        return $this->hasOne(Employee::class);
    }

    public function todos()
    {
        return $this->hasMany(Todo::class);
    }

    /**
     * Get candidates assigned to this user through employee
     */
    public function assignedCandidates()
    {
        return $this->hasManyThrough(
            Candidate::class,
            Employee::class,
            'user_id', // Foreign key on Employee table
            'id', // Foreign key on Candidate table
            'id', // Local key on User table
            'id' // Local key on Employee table
        )->whereHas('assignedEmployees', function ($query) {
            $query->where('employee_id', $this->employee->id);
        });
    }

    /**
     * Get team members if user is a manager
     */
    public function teamMembers()
    {
        if (!$this->employee) {
            return collect();
        }

        return $this->employee->teamMembers();
    }

    /**
     * Get the user who assigned roles to this user
     */
    public function assignedBy()
    {
        return $this->belongsTo(User::class, 'assigned_by');
    }

    /**
     * Get direct permissions relationship
     */
    public function directPermissions(): BelongsToMany
    {
        return $this->belongsToMany(Permission::class, 'user_permissions')->withTimestamps();
    }

    /**
     * Get all permissions for the user through roles
     */
    public function getAllPermissionsAttribute()
    {
        // If roles are already loaded with permissions, use that
        if ($this->relationLoaded('roles') && $this->roles->first()?->relationLoaded('permissions')) {
            return $this->roles->flatMap(function ($role) {
                return $role->permissions;
            })->unique('id')->values();
        }

        // Otherwise, query the database
        return $this->roles()->with('permissions')->get()
            ->flatMap(function ($role) {
                return $role->permissions;
            })
            ->unique('id')
            ->values();
    }

    /**
     * Get all permission slugs for the user
     */
    public function getPermissionSlugsAttribute()
    {
        return $this->all_permissions->pluck('slug')->unique()->values()->toArray();
    }

    /**
     * Check if user has a specific role
     */
    public function hasRole($role)
    {
        if (is_string($role)) {
            return $this->roles->contains('slug', $role);
        }

        return $this->roles->contains('id', $role->id);
    }

    /**
     * Check if user has a specific permission
     */
    public function hasPermission($permissionSlug)
    {
        // Platform admins have all permissions
        if ($this->isPlatformSuperAdmin()) {
            return true;
        }

        // Check through roles
        return $this->roles()
            ->whereHas('permissions', function ($query) use ($permissionSlug) {
                $query->where('slug', $permissionSlug);
            })
            ->exists();
    }

    public function isPlatformSuperAdmin(): bool
    {
        return $this->hasRole('platform_super_admin');
    }

    /**
     * Get primary role slug
     */
    public function getPrimaryRole(): string
    {
        // Try to get from roles hierarchy first
        if ($this->roles && !$this->roles->isEmpty()) {
            $roleHierarchy = [
                'platform_super_admin' => 100,
                'company_owner' => 90,
                'hr_manager' => 80,
                'manager' => 70,
                'interviewer' => 60,
                'employee' => 50,
                'candidate' => 40,
            ];

            $sortedRoles = $this->roles->sortByDesc(function ($role) use ($roleHierarchy) {
                return $roleHierarchy[$role->slug] ?? 0;
            });

            $primaryRole = $sortedRoles->first();
            if ($primaryRole) {
                return $primaryRole->slug;
            }
        }

        // Fallback to existing role check methods
        if ($this->isPlatformSuperAdmin()) return 'platform_super_admin';
        if ($this->isCompanyOwner()) return 'company_owner';
        if ($this->isHRManager()) return 'hr_manager';
        if ($this->isManager()) return 'manager';
        if ($this->isInterviewer()) return 'interviewer';
        if ($this->isEmployee()) return 'employee';
        if ($this->isCandidate()) return 'candidate';

        return '';
    }

    /**
     * Get primary role object
     */
    public function getPrimaryRoleAttribute()
    {
        $roleHierarchy = [
            'platform_super_admin' => 100,
            'company_owner' => 90,
            'hr_manager' => 80,
            'manager' => 70,
            'interviewer' => 60,
            'employee' => 50,
            'candidate' => 40,
        ];

        $roles = $this->roles->sortByDesc(function ($role) use ($roleHierarchy) {
            return $roleHierarchy[$role->slug] ?? 0;
        });

        return $roles->first();
    }

    // For Security Logs 

    // Get recent security logs
    public function recentSecurityLogs()
    {
        return $this->hasMany(UserSecurityLog::class)->orderBy('event_time', 'desc')->limit(10);
    }

    // Get password histories
    public function passwordHistories()
    {
        return $this->hasMany(PasswordHistory::class);
    }

    // Get all security logs
    public function securityLogs()
    {
        return $this->hasMany(UserSecurityLog::class);
    }
}
