<?php

namespace App\Models;

use App\Services\Auth\PasswordService;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Tymon\JWTAuth\Contracts\JWTSubject;
use Illuminate\Support\Facades\Auth;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;


class User extends Authenticatable implements JWTSubject
{
    use HasFactory, Notifiable;

    const CREATED_AT = 'createdon';
    const UPDATED_AT = 'modifiedon';
    public $timestamps = true;

    protected $fillable = [
        // Ownership
        'company_id',

        // Identity
        'email',
        'first_name',
        'last_name',

        // Authentication
        'password',
        'email_verified_at',
        'password_changed_at',
        'last_password_reset_at',
        'force_password_change',

        // Account state
        'is_active',
        'status',
        'is_system',

        // Deactivation / Reactivation
        'deactivated_at',
        'reactivated_at',
        'deactivation_reason',
        'reactivation_reason',

        // Login security
        'last_login_at',
        'last_login_ip',
        'failed_login_attempts',
        'account_locked_until',
        'security_settings',
    ];

    protected $hidden = ['password', 'remember_token'];

    protected $casts = [
        // Dates
        'email_verified_at' => 'datetime',
        'last_login_at' => 'datetime',
        'password_changed_at' => 'datetime',
        'last_password_reset_at' => 'datetime',
        'account_locked_until' => 'datetime',
        'deactivated_at' => 'datetime',
        'reactivated_at' => 'datetime',

        // Booleans
        'is_active' => 'boolean',
        'is_system' => 'boolean',
        'force_password_change' => 'boolean',

        // Integers
        'failed_login_attempts' => 'integer',

        // JSON
        'security_settings' => 'array',
    ];

    protected $appends = [
        'primary_role',
        'role_slugs',
        'permission_slugs',
        'is_platform_super_admin',
        'is_company_owner',
        'is_manager',
        'is_employee',
        'is_candidate',
        'has_associates',
    ];

    // ========== BOOT METHOD ==========
    protected static function booted()
    {
        static::creating(function ($model) {
            if (empty($model->created_by)) {
                $model->created_by = Auth::id() ?? 1;
            }
            if (empty($model->updated_by)) {
                $model->updated_by = Auth::id() ?? 1;
            }
        });

        static::updating(function ($model) {
            $model->updated_by = Auth::id() ?? $model->updated_by;
        });
    }

    // ========== RELATIONSHIPS ==========
    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    public function roles(): BelongsToMany
    {
        return $this->belongsToMany(Role::class, 'user_roles')
            ->withPivot('assigned_by', 'assigned_at')
            ->withTimestamps();
    }

    public function employee(): HasOne
    {
        return $this->hasOne(Employee::class, 'user_id');
    }

    public function candidate(): HasOne
    {
        return $this->hasOne(Candidate::class, 'created_by');
    }

    // ========== JWT METHODS ==========
    public function getJWTIdentifier()
    {
        return $this->getKey();
    }

    public function getJWTCustomClaims()
    {
        return [
            'email' => $this->email,
            'company_id' => $this->company_id,
            'primary_role' => $this->getPrimaryRole(),
            'roles' => $this->getRoleSlugsAttribute(),
            'permissions' => $this->getAllPermissionSlugs(),
            'has_associates' => $this->getHasAssociatesAttribute(),
        ];
    }

    // ========== DYNAMIC MANAGER DETECTION ==========

    /**
     * Check if user has associates (for dynamic manager)
     */
    public function hasAssociates(): bool
    {
        if (!$this->employee) {
            return false;
        }

        return $this->employee->teamMembers()->exists();
    }

    public function getHasAssociatesAttribute(): bool
    {
        return $this->hasAssociates();
    }

    // ========== ROLE METHODS ==========

    /**
     * Get primary role with dynamic manager detection
     */
    public function getPrimaryRole(): string
    {
        // Dynamic manager detection
        if ($this->hasAssociates()) {
            return 'manager';
        }

        // Get roles from database
        $roles = $this->roles()->pluck('slug')->toArray();


        // Role hierarchy (without manager - it's dynamic)
        $roleHierarchy = [
            'platform_super_admin',
            'company_owner',
            'employee',
            'candidate'
        ];

        // Return the highest role user has
        foreach ($roleHierarchy as $role) {
            if (in_array($role, $roles)) {
                return $role;
            }
        }

        return 'employee'; // Default
    }

    public function getPrimaryRoleAttribute(): string
    {
        return $this->getPrimaryRole();
    }

    public function getRoleSlugsAttribute(): array
    {
        $roles = $this->roles()->pluck('slug')->unique()->values()->toArray();

        // Add dynamic manager role if applicable
        if ($this->getPrimaryRole() === 'manager' && !in_array('manager', $roles)) {
            $roles[] = 'manager';
        }

        return $roles;
    }

    public function hasRole(string $roleSlug): bool
    {
        // Special case for dynamic manager
        if ($roleSlug === 'manager') {
            return $this->getPrimaryRole() === 'manager';
        }

        // Database role check for others
        return in_array($roleSlug, $this->roles()->pluck('slug')->toArray());
    }


    // ========== PERMISSION METHODS ==========

    public function hasPermission(string $permissionSlug): bool
    {
        // Platform super admin has all permissions
        if ($this->isPlatformSuperAdmin()) {
            return true;
        }

        return $this->roles()
            ->whereHas('permissions', function ($query) use ($permissionSlug) {
                $query->where('slug', $permissionSlug);
            })
            ->exists();
    }

    public function hasAnyPermission(array $permissionSlugs): bool
    {
        if ($this->isPlatformSuperAdmin()) {
            return true;
        }

        return $this->roles()
            ->whereHas('permissions', function ($query) use ($permissionSlugs) {
                $query->whereIn('slug', $permissionSlugs);
            })
            ->exists();
    }

    public function getAllPermissionSlugs(): array
    {
        if ($this->isPlatformSuperAdmin()) {
            return Permission::pluck('slug')->toArray();
        }

        $permissions = $this->roles()
            ->with('permissions')
            ->get()
            ->flatMap(function ($role) {
                return $role->permissions->pluck('slug');
            })
            ->unique()
            ->values()
            ->toArray();

        // Add dynamic manager permissions
        if ($this->getPrimaryRole() === 'manager') {
            $managerPermissions = Permission::whereHas('roles', function ($query) {
                $query->where('slug', 'manager');
            })->pluck('slug')->toArray();

            $permissions = array_merge($permissions, $managerPermissions);
            $permissions = array_unique($permissions);
        }

        return $permissions;
    }

    public function getPermissionSlugsAttribute(): array
    {
        return $this->getAllPermissionSlugs();
    }

    // ========== ROLE CHECKERS ==========

    public function isPlatformSuperAdmin(): bool
    {
        return $this->hasRole('platform_super_admin');
    }

    public function getIsPlatformSuperAdminAttribute(): bool
    {
        return $this->isPlatformSuperAdmin();
    }

    public function isCompanyOwner(): bool
    {
        return $this->hasRole('company_owner');
    }

    public function getIsCompanyOwnerAttribute(): bool
    {
        return $this->isCompanyOwner();
    }

    public function isManager(): bool
    {
        return $this->getPrimaryRole() === 'manager';
    }

    public function getIsManagerAttribute(): bool
    {
        return $this->isManager();
    }

    public function isEmployee(): bool
    {
        return $this->getPrimaryRole() === 'employee' || $this->hasRole('employee');
    }

    public function getIsEmployeeAttribute(): bool
    {
        return $this->isEmployee();
    }

    public function isCandidate(): bool
    {
        return $this->hasRole('candidate');
    }

    public function getIsCandidateAttribute(): bool
    {
        return $this->isCandidate();
    }

    // ========== ACCESS CONTROL METHODS ==========

    public function canAccessEmployee($employeeId): bool
    {
        if ($this->isPlatformSuperAdmin()) {
            return true;
        }

        $targetEmployee = Employee::find($employeeId);
        if (!$targetEmployee) {
            return false;
        }

        if ($targetEmployee->company_id !== $this->company_id) {
            return false;
        }

        if ($this->isCompanyOwner()) {
            return true;
        }

        if ($this->employee && $this->employee->id == $employeeId) {
            return true;
        }

        if ($this->isManager() && $this->employee) {
            return $this->employee->teamMembers()->where('id', $employeeId)->exists();
        }

        return false;
    }

    public function canAccessCompany(?int $companyId = null): bool
    {
        if ($this->isPlatformSuperAdmin()) {
            return true;
        }

        if (!$companyId) {
            return true;
        }

        return $this->company_id == $companyId;
    }

    public function getAccessibleEmployees()
    {
        $query = Employee::query();

        if ($this->isPlatformSuperAdmin()) {
            return $query;
        }

        $query->where('company_id', $this->company_id);

        if ($this->isCompanyOwner()) {
            return $query;
        }

        if ($this->isManager() && $this->employee) {
            $teamMemberIds = $this->employee->teamMembers()->pluck('id');
            return $query->whereIn('id', $teamMemberIds);
        }

        if ($this->employee) {
            return $query->where('id', $this->employee->id);
        }

        return $query->where('id', 0);
    }

    // ========== HELPER METHODS ==========

    public function getFullNameAttribute(): string
    {
        return trim($this->first_name . ' ' . $this->last_name);
    }

    public function logLogin(): void
    {
        $this->update(['last_login_at' => now()]);
    }

    /**
     * Check if user can perform action using RoleCapabilities
     */
    public function canDo(string $action): bool
    {
        return \App\Helpers\RoleCapabilities::can($action, $this->getPrimaryRole(), $this);
    }

    public function passwordHistories()
    {
        return $this->hasMany(PasswordHistory::class);
    }

    public function securityLogs()
    {
        return $this->hasMany(UserSecurityLog::class);
    }

    // public function securitySettings()
    // {
    //     return $this->hasOneThrough(
    //         PasswordSecuritySetting::class,
    //         Company::class,
    //         'id', // Foreign key on Company table
    //         'company_id', // Foreign key on PasswordSecuritySetting table
    //         'company_id', // Local key on User table
    //         'id' // Local key on Company table
    //     );
    // }


    public function isAccountLocked(): bool
    {
        return $this->account_locked_until && $this->account_locked_until->isFuture();
    }

    /**
     * Get security settings from PasswordService
     */
    public function getSecuritySettings($key = null, $default = null)
    {
        // Use PasswordService to get settings
        $passwordService = app(PasswordService::class);
        $settings = $passwordService->getSecuritySettings($this);

        if ($key) {
            return $settings[$key] ?? $default;
        }

        return $settings;
    }

    public function incrementFailedLoginAttempts(): void
    {
        $this->failed_login_attempts++;
        $maxAttempts = $this->getSecuritySettings('max_login_attempts', 5);

        if ($this->failed_login_attempts >= $maxAttempts) {
            $lockoutMinutes = $this->getSecuritySettings('lockout_duration_minutes', 15);
            $this->account_locked_until = now()->addMinutes($lockoutMinutes);

            // Log the lockout
            UserSecurityLog::logEvent($this, 'account_locked', [
                'reason' => 'too_many_failed_attempts',
                'attempts' => $this->failed_login_attempts,
                'locked_until' => $this->account_locked_until
            ]);
        }

        $this->save();
    }

    public function resetFailedLoginAttempts(): void
    {
        if ($this->failed_login_attempts > 0) {
            $this->failed_login_attempts = 0;
            $this->account_locked_until = null;
            $this->save();
        }
    }


    public function isPasswordExpired(): bool
    {
        $expiryDays = $this->getSecuritySettings('password_expiry_days', 90);

        if (!$this->password_changed_at || $expiryDays <= 0) {
            return false;
        }

        return $this->password_changed_at->addDays($expiryDays)->isPast();
    }

    public function getDaysUntilPasswordExpiry(): int
    {
        if (!$this->password_changed_at) {
            return -1;
        }

        $expiryDays = $this->getSecuritySettings('password_expiry_days', 90);
        $expiryDate = $this->password_changed_at->addDays($expiryDays);

        return now()->diffInDays($expiryDate, false); // Negative if expired
    }

    public function shouldForcePasswordChange(): bool
    {
        return $this->force_password_change || $this->isPasswordExpired();
    }


    public function logActivity(string $activity, array $metadata = []): void
    {
        UserSecurityLog::logEvent($this, $activity, $metadata);
    }

    public function getRecentActivity(int $limit = 20)
    {
        return $this->securityLogs()
            ->orderBy('event_time', 'desc')
            ->limit($limit)
            ->get();
    }
}
