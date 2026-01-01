<?php

namespace App\Services\Role;

use App\Models\Company;
use App\Models\Role;
use App\Models\User;
use Illuminate\Support\Facades\Log;

class RoleService
{
    /**
     * Assign system role to user
     */
    public function assignSystemRole(User $user, string $roleSlug, ?User $assignedBy = null): bool
    {
        try {
            Log::info("Attempting to assign system role", [
                'user_id' => $user->id,
                'role_slug' => $roleSlug,
                'email' => $user->email
            ]);

            $role = Role::where('slug', $roleSlug)
                ->where('is_system_role', true)
                ->first();

            if (!$role) {
                Log::error("System role not found", [
                    'role_slug' => $roleSlug,
                    'available_roles' => Role::where('is_system_role', true)->pluck('slug')->toArray()
                ]);
                return false;
            }

            // Check if user already has this role
            if ($user->roles()->where('role_id', $role->id)->exists()) {
                Log::info("User already has this role", [
                    'user_id' => $user->id,
                    'role_slug' => $roleSlug
                ]);
                return true;
            }

            $assignedById =  config('system.user_id') ?? ($assignedBy ? $assignedBy->id : $user->id);

            $user->roles()->attach($role->id, [
                'assigned_by' => $assignedById,
                'assigned_at' => now(),
            ]);

            Log::info("✅ System role assigned successfully", [
                'user_id' => $user->id,
                'role_slug' => $roleSlug,
                'role_id' => $role->id,
                'role_name' => $role->name
            ]);

            // Reload the user roles to ensure they're fresh
            $user->load('roles');

            return true;
        } catch (\Exception $e) {
            Log::error('❌ Failed to assign system role', [
                'user_id' => $user->id,
                'role_slug' => $roleSlug,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
            return false;
        }
    }

    /**
     * Get user's roles
     */
    public function getUserRoles(User $user): array
    {
        return $user->roles()->get()->toArray();
    }

    /**
     * Check if user has a specific role
     */
    public function userHasRole(User $user, string $roleSlug): bool
    {
        return $user->roles()->where('slug', $roleSlug)->exists();
    }

    /**
     * Remove role from user
     */
    public function removeRoleFromUser(User $user, string $roleSlug): bool
    {
        try {
            $role = Role::where('slug', $roleSlug)->first();

            if (!$role) {
                return false;
            }

            $user->roles()->detach($role->id);

            Log::info("Role removed from user", [
                'user_id' => $user->id,
                'role_slug' => $roleSlug
            ]);

            return true;
        } catch (\Exception $e) {
            Log::error('Failed to remove role from user', [
                'user_id' => $user->id,
                'role_slug' => $roleSlug,
                'error' => $e->getMessage()
            ]);
            return false;
        }
    }

    /**
     * Get all system roles
     */
    public function getSystemRoles(): array
    {
        return Role::where('is_system_role', true)->get()->toArray();
    }

    /**
     * Ensure system roles exist
     */
    public function ensureSystemRolesExist(): void
    {
        $requiredRoles = [
            'platform_super_admin',
            'company_owner',
            'hr_manager',
            'manager',
            'employee',
            'interviewer'
        ];

        foreach ($requiredRoles as $roleSlug) {
            $role = Role::where('slug', $roleSlug)->first();
            if (!$role) {
                Log::warning("Required system role missing: {$roleSlug}");
            }
        }
    }
}
