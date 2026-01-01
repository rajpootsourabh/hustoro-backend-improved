<?php

namespace App\Helpers;

use App\Models\Permission;
use App\Models\Role;
use App\Models\User;

class RoleCapabilities
{
    /**
     * Check if a role can perform a specific action with dynamic manager support
     */
    public static function can(string $action, string $roleSlug, ?User $user = null): bool
    {
        // First check basic permissions (all roles can update own password)
        if ($action === 'update_own_password') {
            return true; // All authenticated users can update their own password
        }

        // Handle dynamic manager
        $effectiveRoleSlug = self::getEffectiveRole($roleSlug, $user);

        // Check permissions from database
        $permissionSlug = self::convertActionToPermissionSlug($action);

        if (!$permissionSlug) {
            return false;
        }

        // Check if role has this permission in database
        $role = Role::where('slug', $effectiveRoleSlug)->first();

        if (!$role) {
            return false;
        }

        return $role->permissions()->where('slug', $permissionSlug)->exists();
    }

    /**
     * Get effective role considering dynamic manager
     */
    private static function getEffectiveRole(string $roleSlug, ?User $user = null): string
    {
        // If user is provided and has employee role with associates, they're a manager
        if ($user && $roleSlug === 'employee' && $user->hasAssociates()) {
            return 'manager';
        }

        return $roleSlug;
    }

    /**
     * Convert action name to permission slug
     */
    private static function convertActionToPermissionSlug(string $action): ?string
    {
        $matrix = config('permissions');

        // Check all categories
        $categories = [
            'basic_permissions',
            'employee_permissions',
            'manager_permissions',
            'company_owner_permissions',
            'candidate_permissions',
            'platform_admin_permissions'
        ];

        foreach ($categories as $category) {
            if (isset($matrix[$category][$action])) {
                $module = self::getModuleFromCategory($category);
                return $module . '.' . str_replace('_', '.', $action);
            }
        }

        return null;
    }

    /**
     * Get module name from category
     */
    private static function getModuleFromCategory(string $category): string
    {
        $mapping = [
            'basic_permissions' => 'profile',
            'employee_permissions' => 'employee',
            'manager_permissions' => 'manager',
            'company_owner_permissions' => 'company',
            'candidate_permissions' => 'candidate',
            'platform_admin_permissions' => 'platform',
        ];

        return $mapping[$category] ?? 'system';
    }

    /**
     * Get all actions a role can perform (with dynamic manager)
     */
    public static function getRoleCapabilities(string $roleSlug, ?User $user = null): array
    {
        $effectiveRoleSlug = self::getEffectiveRole($roleSlug, $user);
        $role = Role::where('slug', $effectiveRoleSlug)->with('permissions')->first();

        if (!$role) {
            return [];
        }

        $capabilities = [];

        foreach ($role->permissions as $permission) {
            $action = self::convertPermissionSlugToAction($permission->slug);
            $category = self::getCategoryFromModule($permission->module);

            $capabilities[$category][] = [
                'action' => $action,
                'description' => $permission->description
            ];
        }

        // If manager, also include employee permissions
        if ($effectiveRoleSlug === 'manager') {
            $employeeRole = Role::where('slug', 'employee')->with('permissions')->first();
            if ($employeeRole) {
                foreach ($employeeRole->permissions as $permission) {
                    $action = self::convertPermissionSlugToAction($permission->slug);
                    $category = self::getCategoryFromModule($permission->module);

                    if (!isset($capabilities[$category])) {
                        $capabilities[$category] = [];
                    }

                    // Add if not already present
                    $exists = false;
                    foreach ($capabilities[$category] as $cap) {
                        if ($cap['action'] === $action) {
                            $exists = true;
                            break;
                        }
                    }

                    if (!$exists) {
                        $capabilities[$category][] = [
                            'action' => $action,
                            'description' => $permission->description
                        ];
                    }
                }
            }
        }

        return $capabilities;
    }


    /**
     * Check multiple actions at once
     */
    public static function canAll(array $actions, string $roleSlug, ?User $user = null): bool
    {
        foreach ($actions as $action) {
            if (!self::can($action, $roleSlug, $user)) {
                return false;
            }
        }
        return true;
    }

    /**
     * Check any of the actions
     */
    public static function canAny(array $actions, string $roleSlug, ?User $user = null): bool
    {
        foreach ($actions as $action) {
            if (self::can($action, $roleSlug, $user)) {
                return true;
            }
        }
        return false;
    }

    /**
     * Get all available actions
     */
    public static function getAllActions(): array
    {
        $permissions = Permission::with('roles')->get();
        $actions = [];

        foreach ($permissions as $permission) {
            $action = self::convertPermissionSlugToAction($permission->slug);
            $category = self::getCategoryFromModule($permission->module);

            $actions[] = [
                'action' => $action,
                'category' => $category,
                'description' => $permission->description,
                'allowed_roles' => $permission->roles->pluck('slug')->toArray(),
            ];
        }

        return $actions;
    }

    /**
     * Sync permissions from config to database
     */
    public static function syncPermissionsFromConfig(): array
    {
        $matrix = config('permissions');
        $results = [
            'created' => 0,
            'updated' => 0,
            'errors' => []
        ];

        foreach ($matrix as $category => $actions) {
            foreach ($actions as $action => $allowedRoles) {
                try {
                    $module = self::getModuleFromCategory($category);
                    $slug = $module . '.' . str_replace('_', '.', $action);
                    $description = self::getActionDescription($action);

                    $permission = Permission::updateOrCreate(
                        ['slug' => $slug],
                        [
                            'name' => ucwords(str_replace('_', ' ', $action)),
                            'module' => $module,
                            'scope' => ($category === 'platform_admin_permissions') ? 'platform' : 'company',
                            'description' => $description,
                            'category' => $category,
                        ]
                    );

                    // Sync roles for this permission
                    $roles = Role::whereIn('slug', $allowedRoles)->get();
                    $permission->roles()->sync($roles->pluck('id'));

                    $results['created']++;
                } catch (\Exception $e) {
                    $results['errors'][] = "Failed to sync permission {$action}: " . $e->getMessage();
                }
            }
        }

        return $results;
    }

    private static function convertPermissionSlugToAction(string $permissionSlug): string
    {
        $parts = explode('.', $permissionSlug);
        array_shift($parts); // Remove module
        return implode('_', $parts);
    }

    private static function getCategoryFromModule(string $module): string
    {
        $mapping = [
            'profile' => 'basic_permissions',
            'employee' => 'employee_permissions',
            'manager' => 'manager_permissions',
            'company' => 'company_owner_permissions',
            'candidate' => 'candidate_permissions',
            'platform' => 'platform_admin_permissions',
        ];

        return $mapping[$module] ?? 'other_permissions';
    }
    /**
     * Get capabilities summary for a role
     */
    public static function getRoleCapabilitiesSummary(string $roleSlug): array
    {
        $role = Role::where('slug', $roleSlug)->first();

        if (!$role) {
            return [
                'role' => $roleSlug,
                'total_actions' => 0,
                'category_summary' => [],
                'capabilities' => [],
            ];
        }

        $capabilities = self::getRoleCapabilities($roleSlug);
        $summary = [];

        foreach ($capabilities as $category => $actions) {
            $summary[$category] = count($actions);
        }

        return [
            'role' => $roleSlug,
            'role_name' => $role->name,
            'description' => $role->description,
            'total_actions' => array_sum($summary),
            'category_summary' => $summary,
            'capabilities' => $capabilities,
        ];
    }

    /**
     * Get all permissions for a role including dynamic manager inheritance
     */
    public static function getRolePermissions(string $roleSlug, ?User $user = null): array
    {
        $effectiveRoleSlug = self::getEffectiveRole($roleSlug, $user);
        $role = Role::where('slug', $effectiveRoleSlug)->with('permissions')->first();

        if (!$role) {
            return [];
        }

        $permissions = $role->permissions->map(function ($permission) {
            return [
                'id' => $permission->id,
                'name' => $permission->name,
                'slug' => $permission->slug,
                'module' => $permission->module,
                'description' => $permission->description,
            ];
        })->toArray();

        // If manager, also include employee permissions
        if ($effectiveRoleSlug === 'manager') {
            $employeeRole = Role::where('slug', 'employee')->with('permissions')->first();
            if ($employeeRole) {
                $employeePermissions = $employeeRole->permissions->map(function ($permission) {
                    return [
                        'id' => $permission->id,
                        'name' => $permission->name,
                        'slug' => $permission->slug,
                        'module' => $permission->module,
                        'description' => $permission->description,
                    ];
                })->toArray();

                // Merge and remove duplicates
                $permissions = array_merge($permissions, $employeePermissions);
                $permissions = array_unique($permissions, SORT_REGULAR);
            }
        }

        return $permissions;
    }

    /**
     * Get action description (updated with new permissions)
     */
    public static function getActionDescription(string $action): string
    {
        $descriptions = [
            // Basic permissions
            'update_own_password' => 'Update own password',

            // Employee permissions
            'view_own_profile' => 'View and update own profile',
            'update_own_profile' => 'Update own profile',
            'apply_for_timeoff' => 'Apply for time-off and view own time-off requests',
            'view_own_timeoff' => 'View own time-off requests',
            'create_jobs' => 'Create jobs',
            'add_candidates' => 'Add candidates',
            'view_assigned_candidates' => 'Full read access to assigned candidates only',
            'move_assigned_candidates' => 'Move assigned candidates to next hiring stages',
            'comment_on_candidates' => 'Comment on candidates',
            'add_reviews' => 'Add reviews to candidates',
            'schedule_interviews' => 'Schedule interviews',
            'send_emails' => 'Send emails',
            'reject_assigned_candidates' => 'Reject assigned candidates',

            // Manager permissions
            'view_team_members' => 'View team members (employees reporting to them)',
            'update_team_passwords' => 'Update team members\' passwords',

            // Company Owner permissions
            'read_all_employees' => 'Read-only access to all employees',
            'read_all_candidates' => 'Read-only access to all candidates',
            'read_company_data' => 'Read-only access to company data',
            'create_jobs' => 'Create jobs',
            'add_candidates' => 'Add candidates',
            'create_employee' => 'Create new employee record',
            'move_candidates' => 'Move candidates through hiring pipeline',
            'generate_document_links' => 'Generate document links for candidates',
            'view_filled_documents' => 'View filled candidate documents',
            'delete_employee' => 'Delete employee record',

            // Candidate permissions
            'view_own_profile' => 'View and update own profile',
            'update_own_profile' => 'Update own profile',
            'apply_for_jobs' => 'Apply for jobs',
            'view_application_status' => 'View own application status and documents',
            'view_own_documents' => 'View own documents',

            // Platform Admin permissions
            'full_crud_companies' => 'Full CRUD access to companies',
            'full_crud_employees' => 'Full CRUD access to employees',
            'full_crud_candidates' => 'Full CRUD access to candidates',
            'full_crud_jobs' => 'Full CRUD access to jobs',
            'full_crud_roles' => 'Full CRUD access to roles',
            'full_crud_system_data' => 'Full CRUD access to system data',
            'deactivate_companies' => 'Deactivate or delete companies',
            'delete_companies' => 'Delete companies',
            'deactivate_employees' => 'Deactivate or delete employees',
            'delete_employees' => 'Delete employees',
            'delete_candidates' => 'Delete candidates',
        ];

        return $descriptions[$action] ?? ucwords(str_replace('_', ' ', $action));
    }
}
