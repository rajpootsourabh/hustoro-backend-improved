<?php

namespace App\Models;

use App\Models\Relations\EmployeeRelations;
use App\Models\Scopes\EmployeeScopes;
use Illuminate\Database\Eloquent\Factories\HasFactory;


class Employee extends BaseModel
{
    use HasFactory, EmployeeRelations, EmployeeScopes;

    protected $fillable = [
        'user_id',
        'company_id',
        'employee_code',
        'first_name',
        'manager_id',
        'last_name',
        'middle_name',
        'preferred_name',
        'phone',
        'personal_email',
        'profile_image',
        'status',
        'hire_date',
    ];

    protected $casts = [
        'hire_date' => 'date',
    ];

    protected static function booted()
    {
        static::saved(function ($employee) {
            // Sync manager role when employee is saved
            $employee->hasAssociates(); // This will trigger syncManagerRole
        });

        static::deleted(function ($employee) {
            // Remove manager role when employee is deleted
            if ($employee->user) {
                $managerRole = Role::where('slug', 'manager')->first();
                if ($managerRole) {
                    $employee->user->roles()->detach($managerRole->id);
                }
            }
        });
    }

    // Accessors
    public function getFullNameAttribute()
    {
        return trim("{$this->first_name} {$this->last_name}");
    }

    public function syncManagerRoleBasedOnAssociates(): void
    {
        $hasAssociates = $this->teamMembers()->exists();
        $this->syncManagerRole($hasAssociates);
    }
}
