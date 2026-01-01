<?php

namespace App\Http\Resources\Api\V1\User;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class UserResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        // Get primary role FIRST (before loading relations)
        $primaryRole = $this->getPrimaryRole();

        // Lazy load only what's needed
        $this->loadMissing([
            'company',
            'employee' => function ($query) {
                $query->select([
                    'id',
                    'user_id',
                    'employee_code',
                    'first_name',
                    'last_name',
                    'manager_id',
                    'status'
                ]);
            }
        ]);

        return [
            // Basic Info
            'id' => $this->id,
            'email' => $this->email,
            'first_name' => $this->first_name,
            'last_name' => $this->last_name,
            'full_name' => $this->getFullNameAttribute(),
            'is_active' => (bool) $this->is_active,
            'last_login_at' => $this->last_login_at?->toISOString(),
            'email_verified_at' => $this->email_verified_at?->toISOString(),
            'created_on' => $this->createdon?->toISOString(),
            'modified_on' => $this->modifiedon?->toISOString(),

            // Role Information (for frontend routing/UI)
            'primary_role' => $primaryRole,
            'role_slugs' => $this->getRoleSlugsAttribute(),

            // Role checks (for conditional rendering)
            'is_platform_super_admin' => $this->isPlatformSuperAdmin(),
            'is_company_owner' => $this->isCompanyOwner(),
            'is_manager' => $this->isManager(),
            'is_employee' => $this->isEmployee(),
            'is_candidate' => $this->isCandidate(),
            'has_associates' => $this->hasAssociates(), // Important for dynamic manager

            // Company Info (for company-scoped requests)
            'company' => $this->when($this->company_id, function () {
                return [
                    'id' => $this->company->id,
                    'name' => $this->company->name,
                    'website' => $this->company->website,
                    'status' => $this->company->status,
                    'is_active' => (bool) $this->company->is_active,
                ];
            }),

            // Employee Info (if exists)
            'employee' => $this->whenLoaded('employee', function () {
                return [
                    'id' => $this->employee->id,
                    'employee_code' => $this->employee->employee_code,
                    'first_name' => $this->employee->first_name,
                    'last_name' => $this->employee->last_name,
                    'full_name' => $this->employee->full_name,
                    'status' => $this->employee->status,
                    'is_manager' => $this->isManager(), // Use user's method for consistency
                    'has_team_members' => $this->employee->teamMembers()->exists(),
                    'manager_id' => $this->employee->manager_id,
                ];
            }, null),

            // Minimal Role Info (for display only)
            'roles' => $this->when($request->has('include_roles'), function () {
                $this->loadMissing('roles');
                return $this->roles->map(fn($role) => [
                    'id' => $role->id,
                    'name' => $role->name,
                    'slug' => $role->slug,
                    'scope' => $role->scope,
                ]);
            }),

            // Permission slugs ONLY (for frontend capability checks)
            'permissions' => $this->when($request->has('include_permissions'), function () {
                return $this->getAllPermissionSlugs();
            }, []), // Return empty array by default for security

            // Frontend navigation/routing helpers
            'ui_context' => $this->getUIContext(),

            // For JWT token refresh
            'token_expiry' => $this->when($request->has('include_token_info'), function () {
                return [
                    'expires_in' => config('jwt.ttl') * 60,
                    'refresh_token_available' => true,
                ];
            }),
        ];
    }

    /**
     * Get UI context for frontend (what sections user can access)
     */
    private function getUIContext(): array
    {
        $context = [
            'can_access_dashboard' => true, // All authenticated users
            'can_manage_employees' => $this->canDo('create_employee') ||
                $this->isCompanyOwner() ||
                $this->isPlatformSuperAdmin(),
            'can_manage_candidates' => $this->canDo('add_candidates'),
            'can_view_reports' => $this->isManager() || $this->isCompanyOwner(),
            'can_manage_team' => $this->isManager(),
            'can_apply_leave' => $this->canDo('apply_for_timeoff'),
            'can_view_own_profile' => $this->canDo('view_own_profile'),
        ];

        // Add role-specific contexts
        if ($this->isPlatformSuperAdmin()) {
            $context['platform_admin'] = true;
            $context['can_manage_companies'] = true;
            $context['can_manage_system'] = true;
        }

        if ($this->isCompanyOwner()) {
            $context['company_owner'] = true;
            $context['can_view_company_reports'] = true;
            $context['can_manage_company_settings'] = true;
        }

        if ($this->isManager()) {
            $context['manager'] = true;
            $context['can_approve_leave'] = $this->canDo('update_team_members');
            $context['can_view_team_hierarchy'] = true;
        }

        return $context;
    }
}
