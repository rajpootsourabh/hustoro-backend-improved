#Important Files
1. Role Capabilities -> namespace App\Helpers
<?php

namespace App\Helpers;

class RoleCapabilities
{
    /**
     * Check if a role can perform a specific action
     */
    public static function can(string $action, string $roleSlug): bool
    {
        $allActions = config('permissions');
        
        foreach ($allActions as $category => $actions) {
            if (isset($actions[$action])) {
                return in_array($roleSlug, $actions[$action]);
            }
        }
        
        return false;
    }

    /**
     * Get all actions a role can perform
     */
    public static function getRoleCapabilities(string $roleSlug): array
    {
        $capabilities = [];
        $allActions = config('permissions');
        
        foreach ($allActions as $category => $actions) {
            foreach ($actions as $action => $roles) {
                if (in_array($roleSlug, $roles)) {
                    $capabilities[$category][] = [
                        'action' => $action,
                        'description' => self::getActionDescription($action)
                    ];
                }
            }
        }
        
        return $capabilities;
    }

    /**
     * Get all roles that can perform a specific action
     */
    public static function getRolesForAction(string $action): array
    {
        $allActions = config('permissions');
        
        foreach ($allActions as $category => $actions) {
            if (isset($actions[$action])) {
                return $actions[$action];
            }
        }
        
        return [];
    }

    /**
     * Get human-readable action description
     */
    public static function getActionDescription(string $action): string
    {
        $descriptions = [
            // Candidate actions
            'move_to_next_stage' => 'Move candidate to next hiring stage',
            'move_to_previous_stage' => 'Move candidate to previous hiring stage',
            'reject_candidate' => 'Reject candidate from hiring process',
            'shortlist_candidate' => 'Shortlist candidate for further consideration',
            'send_email_to_candidate' => 'Send email communication to candidate',
            'schedule_interview' => 'Schedule interview with candidate',
            'reschedule_interview' => 'Reschedule existing interview',
            'cancel_interview' => 'Cancel scheduled interview',
            'submit_interview_feedback' => 'Submit interview feedback',
            'review_candidate' => 'Review candidate profile and application',
            'add_notes_to_candidate' => 'Add internal notes to candidate profile',
            'attach_documents_to_candidate' => 'Attach documents to candidate profile',
            'change_candidate_status' => 'Change candidate hiring status',
            'assign_candidate_to_employee' => 'Assign candidate to specific employee',
            'unassign_candidate_from_employee' => 'Unassign candidate from employee',
            'view_candidate_salary_expectations' => 'View candidate salary expectations',
            'view_candidate_personal_info' => 'View candidate personal information',
            'view_candidate_contact_info' => 'View candidate contact information',
            'export_candidate_data' => 'Export candidate data',
            'create_candidate' => 'Create new candidate profile',
            'edit_candidate_details' => 'Edit candidate profile details',
            'delete_candidate' => 'Delete candidate profile',
            'hire_candidate' => 'Hire candidate and create employee record',
            'make_offer_to_candidate' => 'Make job offer to candidate',
            'negotiate_salary_with_candidate' => 'Negotiate salary with candidate',
            'send_onboarding_documents' => 'Send onboarding documents to candidate',
            'mark_candidate_as_onboarded' => 'Mark candidate as onboarded',
            
            // Employee actions
            'create_employee' => 'Create new employee record',
            'edit_employee_details' => 'Edit employee profile details',
            'edit_own_details' => 'Edit own profile details',
            'delete_employee' => 'Delete employee record',
            'activate_employee_account' => 'Activate employee user account',
            'deactivate_employee_account' => 'Deactivate employee user account',
            'reset_employee_password' => 'Reset password for another employee',
            'update_own_password' => 'Update own password',
            'view_employee_salary' => 'View employee salary information',
            'edit_employee_salary' => 'Edit employee salary information',
            'view_employee_performance_reviews' => 'View employee performance reviews',
            'conduct_employee_performance_review' => 'Conduct employee performance review',
            'approve_employee_leave' => 'Approve employee leave requests',
            'reject_employee_leave' => 'Reject employee leave requests',
            'view_employee_documents' => 'View employee documents',
            'upload_employee_documents' => 'Upload documents for employee',
            'delete_employee_documents' => 'Delete employee documents',
            'assign_employee_to_manager' => 'Assign employee to a manager',
            'change_employee_role' => 'Change employee role',
            'send_employee_invitation' => 'Send employee invitation email',
            'resend_employee_invitation' => 'Resend employee invitation email',
            'view_employee_timeline' => 'View employee timeline/activity',
            'add_employee_note' => 'Add note to employee profile',
            'terminate_employee' => 'Terminate employee',
            'rehire_employee' => 'Rehire terminated employee',
            'view_employee_attendance' => 'View employee attendance records',
            'manage_employee_benefits' => 'Manage employee benefits',
            'approve_employee_expenses' => 'Approve employee expense reports',
            
            // Manager actions
            'view_team_members' => 'View team members',
            'view_team_performance' => 'View team performance metrics',
            'assign_tasks_to_team' => 'Assign tasks to team members',
            'approve_team_leave' => 'Approve leave requests for team',
            'conduct_team_meetings' => 'Schedule and conduct team meetings',
            'set_team_goals' => 'Set goals for team',
            'review_team_performance' => 'Review team performance',
            'recommend_promotions' => 'Recommend team members for promotion',
            'request_new_hires' => 'Request new hires for team',
            'manage_team_budget' => 'Manage team budget',
            'view_team_analytics' => 'View team analytics',
            'generate_team_reports' => 'Generate team reports',
            'manage_team_schedule' => 'Manage team schedule',
            'assign_candidates_to_team' => 'Assign candidates to team members',
            'approve_team_expenses' => 'Approve team expenses',
            
            // Platform admin actions
            'view_all_companies' => 'View all companies on platform',
            'create_company' => 'Create new company',
            'delete_company' => 'Delete company',
            'suspend_company' => 'Suspend company account',
            'activate_company' => 'Activate company account',
            'view_company_billing' => 'View company billing information',
            'manage_platform_settings' => 'Manage platform settings',
            'view_platform_analytics' => 'View platform analytics',
            'manage_system_roles' => 'Manage system roles',
            'manage_system_permissions' => 'Manage system permissions',
            'access_all_data' => 'Access all data across platform',
            'impersonate_user' => 'Impersonate any user',
            'view_audit_logs' => 'View audit logs',
            'manage_email_templates' => 'Manage email templates',
            'manage_integrations' => 'Manage integrations',
            'manage_api_keys' => 'Manage API keys',
            'view_system_health' => 'View system health',
            'manage_backups' => 'Manage system backups',
            'manage_subscriptions' => 'Manage company subscriptions',
            
            // Company owner actions
            'manage_company_settings' => 'Manage company settings',
            'manage_company_subscription' => 'Manage company subscription',
            'view_company_financials' => 'View company financials',
            'manage_billing_information' => 'Manage billing information',
            'invite_company_admins' => 'Invite company administrators',
            'manage_company_roles' => 'Manage company-specific roles',
            'export_company_data' => 'Export company data',
            'manage_company_integrations' => 'Manage company integrations',
            'view_company_audit_logs' => 'View company audit logs',
            'manage_company_email_settings' => 'Manage company email settings',
            'manage_company_notifications' => 'Manage company notifications',
            'manage_company_approval_workflows' => 'Manage approval workflows',
            'set_company_policies' => 'Set company policies',
            'manage_company_templates' => 'Manage company templates',
            
            // Self actions
            'view_own_profile' => 'View own profile',
            'edit_own_profile' => 'Edit own profile',
            'change_own_password' => 'Change own password',
            'view_own_documents' => 'View own documents',
            'upload_own_documents' => 'Upload own documents',
            'delete_own_documents' => 'Delete own documents',
            'view_own_leave_balance' => 'View own leave balance',
            'request_leave' => 'Request leave',
            'view_own_salary' => 'View own salary',
            'view_own_performance_reviews' => 'View own performance reviews',
            'view_assigned_candidates' => 'View assigned candidates',
            'view_upcoming_interviews' => 'View upcoming interviews',
            'view_job_applications' => 'View job applications',
            'apply_for_jobs' => 'Apply for jobs',
            'withdraw_application' => 'Withdraw job application',
            'view_interview_feedback' => 'View interview feedback',
            'update_interview_availability' => 'Update interview availability',
        ];
        
        return $descriptions[$action] ?? ucwords(str_replace('_', ' ', $action));
    }

    /**
     * Check multiple actions at once
     */
    public static function canAll(array $actions, string $roleSlug): bool
    {
        foreach ($actions as $action) {
            if (!self::can($action, $roleSlug)) {
                return false;
            }
        }
        return true;
    }

    /**
     * Check any of the actions
     */
    public static function canAny(array $actions, string $roleSlug): bool
    {
        foreach ($actions as $action) {
            if (self::can($action, $roleSlug)) {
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
        $allActions = config('permissions');
        $actions = [];
        
        foreach ($allActions as $category => $categoryActions) {
            foreach ($categoryActions as $action => $roles) {
                $actions[] = [
                    'action' => $action,
                    'category' => $category,
                    'description' => self::getActionDescription($action),
                    'allowed_roles' => $roles,
                ];
            }
        }
        
        return $actions;
    }

    /**
     * Get capabilities summary for a role
     */
    public static function getRoleCapabilitiesSummary(string $roleSlug): array
    {
        $capabilities = self::getRoleCapabilities($roleSlug);
        $summary = [];
        
        foreach ($capabilities as $category => $actions) {
            $summary[$category] = count($actions);
        }
        
        return [
            'role' => $roleSlug,
            'total_actions' => array_sum($summary),
            'category_summary' => $summary,
            'capabilities' => $capabilities,
        ];
    }
}

2. Policies -> namespace App\Policies;
 2.1 CompanyPolicy
 <?php

namespace App\Policies;

use App\Models\Company;
use App\Models\User;
use Illuminate\Auth\Access\HandlesAuthorization;

class CompanyPolicy
{
    use HandlesAuthorization;

    /**
     * Determine whether the user can view any companies.
     */
    public function viewAny(User $user): bool
    {
        // Only platform admin can view all companies
        return $user->isPlatformSuperAdmin();
    }

    /**
     * Determine whether the user can view the company.
     */
    public function view(User $user, Company $company): bool
    {
        // Platform admin can view any company
        if ($user->isPlatformSuperAdmin()) {
            return true;
        }

        // Users can view their own company
        return $user->company_id === $company->id;
    }

    /**
     * Determine whether the user can create companies.
     */
    public function create(User $user): bool
    {
        // Only platform admin can create companies directly
        // Regular users create companies through registration
        return $user->isPlatformSuperAdmin();
    }

    /**
     * Determine whether the user can update the company.
     */
    public function update(User $user, Company $company): bool
    {
        // Platform admin can update any company
        if ($user->isPlatformSuperAdmin()) {
            return true;
        }

        // Check if user belongs to the company
        if ($user->company_id !== $company->id) {
            return false;
        }

        // Only company owner or users with settings permission can update
        return $user->isCompanyOwner() ||
               $user->hasPermission('company.settings.manage');
    }

    /**
     * Determine whether the user can delete the company.
     */
    public function delete(User $user, Company $company): bool
    {
        // Only platform admin can delete companies
        return $user->isPlatformSuperAdmin();
    }

    /**
     * Determine whether the user can manage company settings.
     */
    public function manageSettings(User $user, Company $company): bool
    {
        // Platform admin can manage any company settings
        if ($user->isPlatformSuperAdmin()) {
            return true;
        }

        // Check if user belongs to the company
        if ($user->company_id !== $company->id) {
            return false;
        }

        return $user->isCompanyOwner() ||
               $user->hasPermission('company.settings.manage');
    }

    /**
     * Determine whether the user can manage company subscription.
     */
    public function manageSubscription(User $user, Company $company): bool
    {
        // Platform admin can manage any subscription
        if ($user->isPlatformSuperAdmin()) {
            return true;
        }

        // Check if user belongs to the company
        if ($user->company_id !== $company->id) {
            return false;
        }

        return $user->isCompanyOwner() ||
               $user->hasPermission('company.subscription.manage');
    }

    /**
     * Determine whether the user can view company analytics.
     */
    public function viewAnalytics(User $user, Company $company): bool
    {
        // Platform admin can view analytics of any company
        if ($user->isPlatformSuperAdmin()) {
            return true;
        }

        // Check if user belongs to the company
        if ($user->company_id !== $company->id) {
            return false;
        }

        return $user->hasPermission('company.analytics.view') ||
               $user->isCompanyOwner() ||
               $user->isHRManager();
    }
}
 2.2 EmployeePolicy
 <?php

namespace App\Policies;

use App\Models\Employee;
use App\Models\User;
use Illuminate\Auth\Access\HandlesAuthorization;

class EmployeePolicy
{
    use HandlesAuthorization;

    /**
     * Determine whether the user can view any employees.
     */
    public function viewAny(User $user): bool
    {
        // Platform admin can view all employees
        if ($user->isPlatformSuperAdmin()) {
            return true;
        }

        // Company users need view permission
        return $user->hasPermission('employees.view') ||
               $user->isCompanyOwner() ||
               $user->isHRManager() ||
               $user->isManager();
    }

    /**
     * Determine whether the user can view the employee.
     */
    public function view(User $user, Employee $employee): bool
    {
        // Platform admin can view any employee
        if ($user->isPlatformSuperAdmin()) {
            return true;
        }

        // Check if user belongs to same company
        if ($employee->company_id !== $user->company_id) {
            return false;
        }

        // Employee can view their own profile
        if ($user->employee && $user->employee->id === $employee->id) {
            return true;
        }

        // Manager can view their team members
        if ($user->isManager() && $user->employee) {
            $teamMembers = $user->employee->getAccessibleEmployees();
            if ($teamMembers->contains('id', $employee->id)) {
                return true;
            }
        }

        // Users with permission can view
        return $user->hasPermission('employees.view') ||
               $user->isCompanyOwner() ||
               $user->isHRManager();
    }

    /**
     * Determine whether the user can create employees.
     */
    public function create(User $user): bool
    {
        // Platform admin can create employees in any company
        if ($user->isPlatformSuperAdmin()) {
            return true;
        }

        return $user->hasPermission('employees.manage') ||
               $user->isCompanyOwner() ||
               $user->isHRManager();
    }

    /**
     * Determine whether the user can update the employee.
     */
    public function update(User $user, Employee $employee): bool
    {
        // Platform admin can update any employee
        if ($user->isPlatformSuperAdmin()) {
            return true;
        }

        // Check if user belongs to same company
        if ($employee->company_id !== $user->company_id) {
            return false;
        }

        // Employee can update their own profile
        if ($user->employee && $user->employee->id === $employee->id) {
            return $user->hasPermission('employee.profile.manage');
        }

        // Manager can update their team members
        if ($user->isManager() && $user->employee) {
            $teamMembers = $user->employee->getAccessibleEmployees();
            if ($teamMembers->contains('id', $employee->id)) {
                return $user->hasPermission('employees.manage') ||
                       $user->isCompanyOwner() ||
                       $user->isHRManager();
            }
        }

        // Other users need manage permission
        return $user->hasPermission('employees.manage') ||
               $user->isCompanyOwner() ||
               $user->isHRManager();
    }

    /**
     * Determine whether the user can delete the employee.
     */
    public function delete(User $user, Employee $employee): bool
    {
        // Platform admin can delete any employee
        if ($user->isPlatformSuperAdmin()) {
            return true;
        }

        // Check if user belongs to same company
        if ($employee->company_id !== $user->company_id) {
            return false;
        }

        // Cannot delete yourself
        if ($employee->user_id === $user->id) {
            return false;
        }

        // Only company owner and HR manager can delete employees
        return $user->isCompanyOwner() ||
               $user->isHRManager();
    }

    /**
     * Determine whether the user can view team members.
     */
    public function viewTeam(User $user): bool
    {
        return $user->isManager() ||
               $user->isHRManager() ||
               $user->isCompanyOwner();
    }

    /**
     * Determine whether the user can assign candidates to an employee.
     */
    public function assignCandidate(User $user, Employee $assignee): bool
    {
        // Platform admin can assign to any employee
        if ($user->isPlatformSuperAdmin()) {
            return true;
        }

        // Check if user belongs to same company
        if ($assignee->company_id !== $user->company_id) {
            return false;
        }

        if (!$user->employee) {
            return false;
        }

        // Check if user can assign candidates and if assignee is in their scope
        return $user->hasPermission('candidates.assign') &&
               $user->employee->canAssignCandidateTo($assignee);
    }

    /**
     * Determine whether the user can activate/deactivate employee.
     */
    public function manageStatus(User $user, Employee $employee): bool
    {
        // Platform admin can manage any employee status
        if ($user->isPlatformSuperAdmin()) {
            return true;
        }

        // Check if user belongs to same company
        if ($employee->company_id !== $user->company_id) {
            return false;
        }

        // Cannot manage your own status
        if ($employee->user_id === $user->id) {
            return false;
        }

        // Only company owner and HR manager can manage employee status
        return $user->isCompanyOwner() ||
               $user->isHRManager();
    }

    /**
     * Determine whether the user can invite employees.
     */
    public function invite(User $user): bool
    {
        // Platform admin can invite employees to any company
        if ($user->isPlatformSuperAdmin()) {
            return true;
        }

        return $user->hasPermission('employees.invite') ||
               $user->isCompanyOwner() ||
               $user->isHRManager();
    }

    public function resetPassword(User $user, Employee $employee): bool
    {
        if ($user->isPlatformSuperAdmin()) {
            return true;
        }

        if ($employee->company_id !== $user->company_id) {
            return false;
        }

        // User can reset their own password
        if ($employee->user_id === $user->id) {
            return RoleCapabilities::can('update_own_password', $user->getPrimaryRole());
        }

        // Others can reset password with permission
        return RoleCapabilities::can('reset_employee_password', $user->getPrimaryRole());
    }
}
 2.3 CandidatePolicy
 <?php

namespace App\Policies;

use App\Models\Candidate;
use App\Models\User;
use Illuminate\Auth\Access\HandlesAuthorization;

class CandidatePolicy
{
    use HandlesAuthorization;

    /**
     * Determine whether the user can view any candidates.
     */
    public function viewAny(User $user): bool
    {
        // Platform admin can view all candidates
        if ($user->isPlatformSuperAdmin()) {
            return true;
        }

        // HR, managers, and employees with view permission can view candidates
        return $user->hasPermission('candidates.view') ||
            $user->isHRManager() ||
            $user->isManager() ||
            $user->isCompanyOwner();
    }

    /**
     * Determine whether the user can view the candidate.
     */
    public function view(User $user, Candidate $candidate): bool
    {
        // Platform admin can view any candidate
        if ($user->isPlatformSuperAdmin()) {
            return true;
        }

        // Candidate can view their own profile
        if ($user->isCandidate() && $user->candidate && $user->candidate->id === $candidate->id) {
            return true;
        }

        // Check if user belongs to same company
        if ($candidate->company_id !== $user->company_id) {
            return false;
        }

        // Employee assigned to this candidate can view
        if ($user->employee && $user->employee->assignedCandidates()->where('candidate_id', $candidate->id)->exists()) {
            return true;
        }

        // Users with permission can view
        return $user->hasPermission('candidates.view') ||
            $user->isHRManager() ||
            $user->isManager() ||
            $user->isCompanyOwner();
    }

    /**
     * Determine whether the user can create candidates.
     */
    public function create(User $user): bool
    {
        // Platform admin can create candidates in any company
        if ($user->isPlatformSuperAdmin()) {
            return true;
        }

        // Company users need manage permission
        return $user->hasPermission('candidates.manage') ||
            $user->isCompanyOwner() ||
            $user->isHRManager() ||
            $user->isManager();
    }

    /**
     * Determine whether the user can update the candidate.
     */
    public function update(User $user, Candidate $candidate): bool
    {
        // Platform admin can update any candidate
        if ($user->isPlatformSuperAdmin()) {
            return true;
        }

        // Check if user belongs to same company
        if ($candidate->company_id !== $user->company_id) {
            return false;
        }

        // Candidate can update their own profile
        if ($user->isCandidate() && $user->candidate && $user->candidate->id === $candidate->id) {
            return $user->hasPermission('candidate.profile.manage');
        }

        // Other users need manage permission
        return $user->hasPermission('candidates.manage') ||
            $user->isCompanyOwner() ||
            $user->isHRManager() ||
            $user->isManager();
    }

    /**
     * Determine whether the user can delete the candidate.
     */
    public function delete(User $user, Candidate $candidate): bool
    {
        // Platform admin can delete any candidate
        if ($user->isPlatformSuperAdmin()) {
            return true;
        }

        // Check if user belongs to same company
        if ($candidate->company_id !== $user->company_id) {
            return false;
        }

        // Only company owner and HR manager can delete candidates
        return $user->isCompanyOwner() ||
            $user->isHRManager();
    }

    /**
     * Determine whether the user can assign the candidate.
     */
    public function assign(User $user, Candidate $candidate): bool
    {
        // Platform admin can assign any candidate
        if ($user->isPlatformSuperAdmin()) {
            return true;
        }

        // Check if user belongs to same company
        if ($candidate->company_id !== $user->company_id) {
            return false;
        }

        return $user->hasPermission('candidates.assign') ||
            $user->isCompanyOwner() ||
            $user->isHRManager() ||
            $user->isManager();
    }

    /**
     * Determine whether the user can hire the candidate.
     */
    public function hire(User $user, Candidate $candidate): bool
    {
        // Platform admin can hire any candidate
        if ($user->isPlatformSuperAdmin()) {
            return true;
        }

        // Check if user belongs to same company
        if ($candidate->company_id !== $user->company_id) {
            return false;
        }

        return $user->hasPermission('candidates.hire') ||
            $user->isCompanyOwner() ||
            $user->isHRManager() ||
            $user->isManager();
    }

    /**
     * Determine whether the user can move candidates to the next stage.
     */

    public function moveToNextStage(User $user, Candidate $candidate): bool
    {
        if ($user->isPlatformSuperAdmin()) {
            return true;
        }

        if ($candidate->company_id !== $user->company_id) {
            return false;
        }

        return RoleCapabilities::can('move_to_next_stage', $user->getPrimaryRole());
    }

    /**
     * Determine whether the user can schedule interviews for the candidate.
     */
    public function scheduleInterview(User $user, Candidate $candidate): bool
    {
        if ($user->isPlatformSuperAdmin()) {
            return true;
        }

        if ($candidate->company_id !== $user->company_id) {
            return false;
        }

        return RoleCapabilities::can('schedule_interview', $user->getPrimaryRole());
    }
}


3. SystemSeeder -> namespace Database\Seeders;
<?php

namespace Database\Seeders;

use App\Helpers\RoleCapabilities;
use App\Models\Permission;
use App\Models\Role;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class SystemDataSeeder extends Seeder
{
    public function run()
    {
        DB::statement('SET FOREIGN_KEY_CHECKS=0;');
        
        // Clear existing data
        DB::table('role_permissions')->delete();
        DB::table('permissions')->delete();
        DB::table('roles')->delete();
        
        // Platform-level roles
        $platformRoles = [
            [
                'name' => 'Platform Super Admin',
                'slug' => 'platform_super_admin',
                'description' => 'Full platform access across all companies',
                'scope' => 'platform',
                'is_system_role' => true,
            ]
        ];

        // Company-level roles (global - no company_id)
        $companyRoles = [
            [
                'name' => 'Company Owner',
                'slug' => 'company_owner', 
                'description' => 'Full company access, manage company settings and subscription',
                'scope' => 'company',
                'is_system_role' => true,
            ],
            [
                'name' => 'HR Manager',
                'slug' => 'hr_manager',
                'description' => 'Manage HR operations, employees, candidates, and job posts',
                'scope' => 'company',
                'is_system_role' => true,
            ],
            [
                'name' => 'Manager',
                'slug' => 'manager',
                'description' => 'Manage team, conduct interviews, and hire candidates',
                'scope' => 'company',
                'is_system_role' => true,
            ],
            [
                'name' => 'Employee',
                'slug' => 'employee',
                'description' => 'Basic employee access, view own data and assigned candidates',
                'scope' => 'company',
                'is_system_role' => true,
            ],
            [
                'name' => 'Interviewer',
                'slug' => 'interviewer',
                'description' => 'Can conduct interviews for assigned candidates',
                'scope' => 'company',
                'is_system_role' => true,
            ],
            [
                'name' => 'Candidate',
                'slug' => 'candidate',
                'description' => 'Can manage own profile and view applications',
                'scope' => 'company',
                'is_system_role' => true,
            ]
        ];

        // Create or update roles
        foreach ($platformRoles as $roleData) {
            Role::updateOrCreate(
                ['slug' => $roleData['slug']],
                $roleData
            );
        }

        foreach ($companyRoles as $roleData) {
            Role::updateOrCreate(
                ['slug' => $roleData['slug']],
                $roleData
            );
        }

        $this->createPermissions();
        $this->assignRolePermissions();
        
        DB::statement('SET FOREIGN_KEY_CHECKS=1;');
        
        // Display role capabilities summary
        $this->displayRoleCapabilities();
    }

    private function createPermissions()
    {
        // Generate permissions from the permission matrix
        $matrixPermissions = $this->generatePermissionsFromMatrix();
        
        // Static permissions (your existing ones)
        $staticPermissions = [
            // ========== PLATFORM PERMISSIONS ==========
            ['name' => 'View All Companies', 'slug' => 'platform.companies.view', 'module' => 'platform', 'scope' => 'platform'],
            ['name' => 'Manage All Companies', 'slug' => 'platform.companies.manage', 'module' => 'platform', 'scope' => 'platform'],
            ['name' => 'View Platform Analytics', 'slug' => 'platform.analytics.view', 'module' => 'platform', 'scope' => 'platform'],
            ['name' => 'View Platform Dashboard', 'slug' => 'platform.dashboard.view', 'module' => 'platform', 'scope' => 'platform'],

            // ========== COMPANY PERMISSIONS ==========
            ['name' => 'Manage Company Settings', 'slug' => 'company.settings.manage', 'module' => 'company', 'scope' => 'company'],
            ['name' => 'View Company Dashboard', 'slug' => 'company.dashboard.view', 'module' => 'company', 'scope' => 'company'],
            ['name' => 'View Company Analytics', 'slug' => 'company.analytics.view', 'module' => 'company', 'scope' => 'company'],
            ['name' => 'Manage Company Subscription', 'slug' => 'company.subscription.manage', 'module' => 'company', 'scope' => 'company'],

            // ========== EMPLOYEE PERMISSIONS ==========
            ['name' => 'View Employees', 'slug' => 'employees.view', 'module' => 'employees', 'scope' => 'company'],
            ['name' => 'Manage Employees', 'slug' => 'employees.manage', 'module' => 'employees', 'scope' => 'company'],
            ['name' => 'Invite Employees', 'slug' => 'employees.invite', 'module' => 'employees', 'scope' => 'company'],
            ['name' => 'View Team Members', 'slug' => 'employees.team.view', 'module' => 'employees', 'scope' => 'company'],
            ['name' => 'View Employee Reports', 'slug' => 'employees.reports.view', 'module' => 'employees', 'scope' => 'company'],
            ['name' => 'Manage Own Profile', 'slug' => 'employee.profile.manage', 'module' => 'employees', 'scope' => 'company'],
            ['name' => 'View Own Documents', 'slug' => 'employee.documents.view', 'module' => 'employees', 'scope' => 'company'],
            ['name' => 'Manage Own Documents', 'slug' => 'employee.documents.manage', 'module' => 'employees', 'scope' => 'company'],
            ['name' => 'View Leave Requests', 'slug' => 'leave.requests.view', 'module' => 'employees', 'scope' => 'company'],
            ['name' => 'Manage Leave Requests', 'slug' => 'leave.requests.manage', 'module' => 'employees', 'scope' => 'company'],
            ['name' => 'Approve Leave Requests', 'slug' => 'leave.requests.approve', 'module' => 'employees', 'scope' => 'company'],

            // ========== CANDIDATE PERMISSIONS ==========
            ['name' => 'View Candidates', 'slug' => 'candidates.view', 'module' => 'candidates', 'scope' => 'company'],
            ['name' => 'Manage Candidates', 'slug' => 'candidates.manage', 'module' => 'candidates', 'scope' => 'company'],
            ['name' => 'Assign Candidates', 'slug' => 'candidates.assign', 'module' => 'candidates', 'scope' => 'company'],
            ['name' => 'Hire Candidates', 'slug' => 'candidates.hire', 'module' => 'candidates', 'scope' => 'company'],
            ['name' => 'View Recruitment Analytics', 'slug' => 'candidates.analytics.view', 'module' => 'candidates', 'scope' => 'company'],
            ['name' => 'Generate Candidate Reports', 'slug' => 'candidates.reports.generate', 'module' => 'candidates', 'scope' => 'company'],
            ['name' => 'Assign Interviews', 'slug' => 'interviews.assign', 'module' => 'candidates', 'scope' => 'company'],
            ['name' => 'Conduct Interviews', 'slug' => 'interviews.conduct', 'module' => 'candidates', 'scope' => 'company'],
            ['name' => 'Schedule Interviews', 'slug' => 'interviews.schedule', 'module' => 'candidates', 'scope' => 'company'],
            ['name' => 'View Interview History', 'slug' => 'interviews.history.view', 'module' => 'candidates', 'scope' => 'company'],
            ['name' => 'Manage Own Candidate Profile', 'slug' => 'candidate.profile.manage', 'module' => 'candidates', 'scope' => 'company'],
            ['name' => 'View Own Applications', 'slug' => 'candidate.applications.view', 'module' => 'candidates', 'scope' => 'company'],
            ['name' => 'Apply for Jobs', 'slug' => 'candidate.jobs.apply', 'module' => 'candidates', 'scope' => 'company'],

            // ========== JOB POST PERMISSIONS ==========
            ['name' => 'View Job Posts', 'slug' => 'jobs.view', 'module' => 'jobs', 'scope' => 'company'],
            ['name' => 'Manage Job Posts', 'slug' => 'jobs.manage', 'module' => 'jobs', 'scope' => 'company'],
            ['name' => 'Publish Job Posts', 'slug' => 'jobs.publish', 'module' => 'jobs', 'scope' => 'company'],
            ['name' => 'Close Job Posts', 'slug' => 'jobs.close', 'module' => 'jobs', 'scope' => 'company'],
            ['name' => 'View Job Applications', 'slug' => 'jobs.applications.view', 'module' => 'jobs', 'scope' => 'company'],

            // ========== ANALYTICS & REPORTS PERMISSIONS ==========
            ['name' => 'View Company Analytics', 'slug' => 'analytics.company.view', 'module' => 'analytics', 'scope' => 'company'],
            ['name' => 'View Team Analytics', 'slug' => 'analytics.team.view', 'module' => 'analytics', 'scope' => 'company'],
            ['name' => 'View HR Analytics', 'slug' => 'analytics.hr.view', 'module' => 'analytics', 'scope' => 'company'],
            ['name' => 'Generate Employee Reports', 'slug' => 'reports.employees.generate', 'module' => 'reports', 'scope' => 'company'],
            ['name' => 'Generate Leave Reports', 'slug' => 'reports.leaves.generate', 'module' => 'reports', 'scope' => 'company'],
            ['name' => 'Generate Hiring Reports', 'slug' => 'reports.hiring.generate', 'module' => 'reports', 'scope' => 'company'],
        ];

        // Merge matrix permissions with static permissions
        $allPermissions = array_merge($staticPermissions, $matrixPermissions);

        foreach ($allPermissions as $permissionData) {
            Permission::updateOrCreate(
                ['slug' => $permissionData['slug']],
                $permissionData
            );
        }

        $this->command->info('✓ Created ' . count($allPermissions) . ' permissions');
    }

    private function generatePermissionsFromMatrix(): array
    {
        $permissions = [];
        $matrix = config('permissions');
        
        foreach ($matrix as $category => $actions) {
            foreach ($actions as $action => $roles) {
                $module = $this->getModuleFromCategory($category);
                $scope = $this->getScopeFromCategory($category);
                
                $permissions[] = [
                    'name' => $this->getPermissionName($action),
                    'slug' => $this->getPermissionSlug($action, $category),
                    'module' => $module,
                    'scope' => $scope,
                    'description' => RoleCapabilities::getActionDescription($action),
                    'category' => $category,
                ];
            }
        }
        
        return $permissions;
    }

    private function getModuleFromCategory(string $category): string
    {
        $mapping = [
            'candidate_actions' => 'candidates',
            'employee_actions' => 'employees',
            'manager_actions' => 'managers',
            'platform_admin_actions' => 'platform',
            'company_owner_actions' => 'company',
            'self_actions' => 'profile',
        ];
        
        return $mapping[$category] ?? 'system';
    }

    private function getScopeFromCategory(string $category): string
    {
        return strpos($category, 'platform') !== false ? 'platform' : 'company';
    }

    private function getPermissionName(string $action): string
    {
        return ucwords(str_replace('_', ' ', $action));
    }

    private function getPermissionSlug(string $action, string $category): string
    {
        $module = $this->getModuleFromCategory($category);
        return $module . '.' . str_replace('_', '.', $action);
    }

    private function assignRolePermissions()
    {
        // Clear existing role permissions
        DB::table('role_permissions')->delete();

        // Get all permissions
        $allPermissions = Permission::all()->keyBy('slug');
        
        $roles = Role::all();
        
        foreach ($roles as $role) {
            $permissionIds = [];
            
            // Platform super admin gets all permissions
            if ($role->slug === 'platform_super_admin') {
                $permissionIds = $allPermissions->pluck('id')->toArray();
            } 
            // For other roles, assign based on permission matrix
            else {
                $roleCapabilities = RoleCapabilities::getRoleCapabilities($role->slug);
                
                foreach ($roleCapabilities as $category => $actions) {
                    foreach ($actions as $actionData) {
                        $action = $actionData['action'];
                        $permissionSlug = $this->getPermissionSlug($action, $category);
                        
                        if (isset($allPermissions[$permissionSlug])) {
                            $permissionIds[] = $allPermissions[$permissionSlug]->id;
                        }
                    }
                }
                
                // Also add static permissions based on role
                $staticPermissions = $this->getStaticPermissionsForRole($role->slug);
                foreach ($staticPermissions as $permissionSlug) {
                    if (isset($allPermissions[$permissionSlug])) {
                        $permissionIds[] = $allPermissions[$permissionSlug]->id;
                    }
                }
            }
            
            // Remove duplicates
            $permissionIds = array_unique($permissionIds);
            
            // Assign permissions to role
            $role->permissions()->sync($permissionIds);
            
            $this->command->info("✓ Assigned " . count($permissionIds) . " permissions to {$role->name}");
        }
    }

    private function getStaticPermissionsForRole(string $roleSlug): array
    {
        $permissions = [
            'company_owner' => [
                'company.settings.manage',
                'company.dashboard.view',
                'company.analytics.view',
                'company.subscription.manage',
                'employees.view',
                'employees.manage',
                'employees.invite',
                'employees.team.view',
                'employees.reports.view',
                'employee.profile.manage',
                'employee.documents.view',
                'leave.requests.view',
                'leave.requests.manage',
                'leave.requests.approve',
                'candidates.view',
                'candidates.manage',
                'candidates.assign',
                'candidates.hire',
                'candidates.analytics.view',
                'candidates.reports.generate',
                'interviews.assign',
                'interviews.conduct',
                'interviews.schedule',
                'interviews.history.view',
                'candidate.profile.manage',
                'jobs.view',
                'jobs.manage',
                'jobs.publish',
                'jobs.close',
                'jobs.applications.view',
                'analytics.company.view',
                'analytics.team.view',
                'analytics.hr.view',
                'reports.employees.generate',
                'reports.leaves.generate',
                'reports.hiring.generate',
            ],
            'hr_manager' => [
                'company.dashboard.view',
                'company.analytics.view',
                'employees.view',
                'employees.manage',
                'employees.invite',
                'employees.team.view',
                'employees.reports.view',
                'employee.profile.manage',
                'employee.documents.view',
                'leave.requests.view',
                'leave.requests.manage',
                'leave.requests.approve',
                'candidates.view',
                'candidates.manage',
                'candidates.assign',
                'candidates.hire',
                'candidates.analytics.view',
                'candidates.reports.generate',
                'interviews.assign',
                'interviews.conduct',
                'interviews.schedule',
                'interviews.history.view',
                'candidate.profile.manage',
                'jobs.view',
                'jobs.manage',
                'jobs.publish',
                'jobs.close',
                'jobs.applications.view',
                'analytics.company.view',
                'analytics.team.view',
                'analytics.hr.view',
                'reports.employees.generate',
                'reports.leaves.generate',
                'reports.hiring.generate',
            ],
            'manager' => [
                'company.dashboard.view',
                'employees.view',
                'employees.team.view',
                'employee.profile.manage',
                'employee.documents.view',
                'leave.requests.view',
                'leave.requests.approve',
                'candidates.view',
                'candidates.assign',
                'candidates.hire',
                'interviews.assign',
                'interviews.conduct',
                'interviews.schedule',
                'interviews.history.view',
                'jobs.view',
                'analytics.team.view',
            ],
            'interviewer' => [
                'company.dashboard.view',
                'employee.profile.manage',
                'employee.documents.view',
                'candidates.view',
                'interviews.conduct',
                'interviews.history.view',
            ],
            'employee' => [
                'company.dashboard.view',
                'employee.profile.manage',
                'employee.documents.view',
                'employee.documents.manage',
                'leave.requests.view',
                'candidates.view',
                'jobs.view',
            ],
            'candidate' => [
                'candidate.profile.manage',
                'candidate.applications.view',
                'candidate.jobs.apply',
            ],
        ];
        
        return $permissions[$roleSlug] ?? [];
    }

    private function displayRoleCapabilities()
    {
        $this->command->info("\n=== ROLE CAPABILITIES SUMMARY ===");
        
        $roles = Role::all();
        foreach ($roles as $role) {
            $summary = RoleCapabilities::getRoleCapabilitiesSummary($role->slug);
            
            $this->command->info("\n{$role->name} ({$role->slug}):");
            $this->command->info("  Total Actions: {$summary['total_actions']}");
            
            foreach ($summary['category_summary'] as $category => $count) {
                $categoryName = ucwords(str_replace('_', ' ', $category));
                $this->command->info("  {$categoryName}: {$count} actions");
            }
        }
        
        // Display detailed matrix
        $this->command->info("\n=== DETAILED ACTION MATRIX ===");
        $allActions = RoleCapabilities::getAllActions();
        
        foreach ($allActions as $action) {
            $this->command->info("\n{$action['description']} ({$action['action']}):");
            $this->command->info("  Category: {$action['category']}");
            $this->command->info("  Allowed Roles: " . implode(', ', $action['allowed_roles']));
        }
    }
}

4. Permissions -> config\permissions.php
<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Permission Matrix
    |--------------------------------------------------------------------------
    |
    | Defines what each role can do in the system.
    | Format: 'action' => ['roles_that_can_perform']
    |
    */

    'candidate_actions' => [
        'move_to_next_stage' => ['company_owner', 'hr_manager', 'manager'],
        'move_to_previous_stage' => ['company_owner', 'hr_manager', 'manager'],
        'reject_candidate' => ['company_owner', 'hr_manager', 'manager'],
        'shortlist_candidate' => ['company_owner', 'hr_manager', 'manager', 'interviewer'],
        'send_email_to_candidate' => ['company_owner', 'hr_manager', 'manager'],
        'schedule_interview' => ['company_owner', 'hr_manager', 'manager'],
        'reschedule_interview' => ['company_owner', 'hr_manager', 'manager', 'interviewer'],
        'cancel_interview' => ['company_owner', 'hr_manager', 'manager', 'interviewer'],
        'submit_interview_feedback' => ['company_owner', 'hr_manager', 'manager', 'interviewer'],
        'review_candidate' => ['company_owner', 'hr_manager', 'manager', 'interviewer'],
        'add_notes_to_candidate' => ['company_owner', 'hr_manager', 'manager', 'interviewer', 'employee'],
        'attach_documents_to_candidate' => ['company_owner', 'hr_manager', 'manager'],
        'change_candidate_status' => ['company_owner', 'hr_manager', 'manager'],
        'assign_candidate_to_employee' => ['company_owner', 'hr_manager', 'manager'],
        'unassign_candidate_from_employee' => ['company_owner', 'hr_manager', 'manager'],
        'view_candidate_salary_expectations' => ['company_owner', 'hr_manager'],
        'view_candidate_personal_info' => ['company_owner', 'hr_manager'],
        'view_candidate_contact_info' => ['company_owner', 'hr_manager', 'manager', 'interviewer', 'employee'],
        'export_candidate_data' => ['company_owner', 'hr_manager'],
        'create_candidate' => ['company_owner', 'hr_manager', 'manager'],
        'edit_candidate_details' => ['company_owner', 'hr_manager', 'manager'],
        'delete_candidate' => ['company_owner', 'hr_manager'],
        'hire_candidate' => ['company_owner', 'hr_manager', 'manager'],
        'make_offer_to_candidate' => ['company_owner', 'hr_manager'],
        'negotiate_salary_with_candidate' => ['company_owner', 'hr_manager'],
        'send_onboarding_documents' => ['company_owner', 'hr_manager'],
        'mark_candidate_as_onboarded' => ['company_owner', 'hr_manager'],
    ],

    'employee_actions' => [
        'create_employee' => ['company_owner', 'hr_manager'],
        'edit_employee_details' => ['company_owner', 'hr_manager', 'manager'],
        'edit_own_details' => ['company_owner', 'hr_manager', 'manager', 'interviewer', 'employee'],
        'delete_employee' => ['company_owner', 'hr_manager'],
        'activate_employee_account' => ['company_owner', 'hr_manager'],
        'deactivate_employee_account' => ['company_owner', 'hr_manager'],
        'reset_employee_password' => ['company_owner', 'hr_manager'],
        'update_own_password' => ['company_owner', 'hr_manager', 'manager', 'interviewer', 'employee', 'candidate'],
        'view_employee_salary' => ['company_owner', 'hr_manager'],
        'edit_employee_salary' => ['company_owner', 'hr_manager'],
        'view_employee_performance_reviews' => ['company_owner', 'hr_manager', 'manager'],
        'conduct_employee_performance_review' => ['company_owner', 'hr_manager', 'manager'],
        'approve_employee_leave' => ['company_owner', 'hr_manager', 'manager'],
        'reject_employee_leave' => ['company_owner', 'hr_manager', 'manager'],
        'view_employee_documents' => ['company_owner', 'hr_manager', 'manager'],
        'upload_employee_documents' => ['company_owner', 'hr_manager', 'manager'],
        'delete_employee_documents' => ['company_owner', 'hr_manager'],
        'assign_employee_to_manager' => ['company_owner', 'hr_manager'],
        'change_employee_role' => ['company_owner', 'hr_manager'],
        'send_employee_invitation' => ['company_owner', 'hr_manager'],
        'resend_employee_invitation' => ['company_owner', 'hr_manager'],
        'view_employee_timeline' => ['company_owner', 'hr_manager', 'manager'],
        'add_employee_note' => ['company_owner', 'hr_manager', 'manager'],
        'terminate_employee' => ['company_owner', 'hr_manager'],
        'rehire_employee' => ['company_owner', 'hr_manager'],
        'view_employee_attendance' => ['company_owner', 'hr_manager', 'manager'],
        'manage_employee_benefits' => ['company_owner', 'hr_manager'],
        'approve_employee_expenses' => ['company_owner', 'hr_manager', 'manager'],
    ],

    'manager_actions' => [
        'view_team_members' => ['company_owner', 'hr_manager', 'manager'],
        'view_team_performance' => ['company_owner', 'hr_manager', 'manager'],
        'assign_tasks_to_team' => ['company_owner', 'hr_manager', 'manager'],
        'approve_team_leave' => ['company_owner', 'hr_manager', 'manager'],
        'conduct_team_meetings' => ['company_owner', 'hr_manager', 'manager'],
        'set_team_goals' => ['company_owner', 'hr_manager', 'manager'],
        'review_team_performance' => ['company_owner', 'hr_manager', 'manager'],
        'recommend_promotions' => ['company_owner', 'hr_manager', 'manager'],
        'request_new_hires' => ['company_owner', 'hr_manager', 'manager'],
        'manage_team_budget' => ['company_owner', 'hr_manager', 'manager'],
        'view_team_analytics' => ['company_owner', 'hr_manager', 'manager'],
        'generate_team_reports' => ['company_owner', 'hr_manager', 'manager'],
        'manage_team_schedule' => ['company_owner', 'hr_manager', 'manager'],
        'assign_candidates_to_team' => ['company_owner', 'hr_manager', 'manager'],
        'approve_team_expenses' => ['company_owner', 'hr_manager', 'manager'],
    ],

    'platform_admin_actions' => [
        'view_all_companies' => ['platform_super_admin'],
        'create_company' => ['platform_super_admin'],
        'delete_company' => ['platform_super_admin'],
        'suspend_company' => ['platform_super_admin'],
        'activate_company' => ['platform_super_admin'],
        'view_company_billing' => ['platform_super_admin'],
        'manage_platform_settings' => ['platform_super_admin'],
        'view_platform_analytics' => ['platform_super_admin'],
        'manage_system_roles' => ['platform_super_admin'],
        'manage_system_permissions' => ['platform_super_admin'],
        'access_all_data' => ['platform_super_admin'],
        'impersonate_user' => ['platform_super_admin'],
        'view_audit_logs' => ['platform_super_admin'],
        'manage_email_templates' => ['platform_super_admin'],
        'manage_integrations' => ['platform_super_admin'],
        'manage_api_keys' => ['platform_super_admin'],
        'view_system_health' => ['platform_super_admin'],
        'manage_backups' => ['platform_super_admin'],
        'manage_subscriptions' => ['platform_super_admin'],
    ],

    'company_owner_actions' => [
        'manage_company_settings' => ['company_owner'],
        'manage_company_subscription' => ['company_owner'],
        'view_company_financials' => ['company_owner'],
        'manage_billing_information' => ['company_owner'],
        'invite_company_admins' => ['company_owner'],
        'manage_company_roles' => ['company_owner'],
        'export_company_data' => ['company_owner'],
        'manage_company_integrations' => ['company_owner'],
        'view_company_audit_logs' => ['company_owner'],
        'manage_company_email_settings' => ['company_owner'],
        'manage_company_notifications' => ['company_owner'],
        'manage_company_approval_workflows' => ['company_owner'],
        'set_company_policies' => ['company_owner'],
        'manage_company_templates' => ['company_owner'],
    ],

    'self_actions' => [
        'view_own_profile' => ['company_owner', 'hr_manager', 'manager', 'interviewer', 'employee', 'candidate'],
        'edit_own_profile' => ['company_owner', 'hr_manager', 'manager', 'interviewer', 'employee', 'candidate'],
        'change_own_password' => ['company_owner', 'hr_manager', 'manager', 'interviewer', 'employee', 'candidate'],
        'view_own_documents' => ['company_owner', 'hr_manager', 'manager', 'interviewer', 'employee', 'candidate'],
        'upload_own_documents' => ['company_owner', 'hr_manager', 'manager', 'interviewer', 'employee', 'candidate'],
        'delete_own_documents' => ['company_owner', 'hr_manager', 'manager', 'interviewer', 'employee', 'candidate'],
        'view_own_leave_balance' => ['company_owner', 'hr_manager', 'manager', 'interviewer', 'employee'],
        'request_leave' => ['company_owner', 'hr_manager', 'manager', 'interviewer', 'employee'],
        'view_own_salary' => ['company_owner', 'hr_manager', 'manager', 'interviewer', 'employee'],
        'view_own_performance_reviews' => ['company_owner', 'hr_manager', 'manager', 'interviewer', 'employee'],
        'view_assigned_candidates' => ['company_owner', 'hr_manager', 'manager', 'interviewer', 'employee'],
        'view_upcoming_interviews' => ['company_owner', 'hr_manager', 'manager', 'interviewer', 'employee'],
        'view_job_applications' => ['candidate'],
        'apply_for_jobs' => ['candidate'],
        'withdraw_application' => ['candidate'],
        'view_interview_feedback' => ['candidate'],
        'update_interview_availability' => ['candidate'],
    ],
];

5. Middlewares -> namespace App\Http\Middleware;
 5.1 CandidateMiddleware
 <?php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CandidateMiddleware
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (!$user) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized: Authentication required',
                'timestamp' => now()->toISOString(),
                'code' => 401,
                'error_code' => 'AUTH_REQUIRED'
            ], 401);
        }

        if (!$user->isCandidate()) {
            return response()->json([
                'success' => false,
                'message' => 'Forbidden: Candidate access required',
                'timestamp' => now()->toISOString(),
                'code' => 403,
                'error_code' => 'CANDIDATE_REQUIRED'
            ], 403);
        }

        return $next($request);
    }
}
 5.2 CanManageEmployees
 <?php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CanManageEmployees
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (!$user) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized: Authentication required',
                'timestamp' => now()->toISOString(),
                'code' => 401,
                'error_code' => 'AUTH_REQUIRED'
            ], 401);
        }

        // Check if user has permission to manage employees or is company owner
        if (!$user->hasPermission('employees.manage') && !$user->hasRole('company_owner')) {
            return response()->json([
                'success' => false,
                'message' => 'You do not have permission to manage employees.',
                'timestamp' => now()->toISOString(),
                'code' => 403,
                'error_code' => 'EMPLOYEE_MANAGEMENT_DENIED'
            ], 403);
        }

        // Ensure user belongs to a company
        if (!$user->company_id) {
            return response()->json([
                'success' => false,
                'message' => 'User does not belong to any company.',
                'timestamp' => now()->toISOString(),
                'code' => 403,
                'error_code' => 'NO_COMPANY_ASSOCIATION'
            ], 403);
        }

        return $next($request);
    }
}
 5.3 CheckPermission
 <?php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CheckPermission
{
    public function handle(Request $request, Closure $next, $permission): Response
    {
        $user = $request->user();

        if (!$user) {
            return response()->json([
                'success' => false,
                'message' => 'Authentication required. Please log in.',
                'timestamp' => now()->toISOString(),
                'code' => 401,
                'error' => [
                    'code' => 'AUTHENTICATION_REQUIRED',
                    'details' => 'Valid authentication token is required'
                ]
            ], 401);
        }

        // Platform super admin bypasses all permission checks
        if ($user->isPlatformSuperAdmin()) {
            return $next($request);
        }

        // Check if user has the required permission
        if ($user->hasPermission($permission)) {
            return $next($request);
        }

        // Get permission action description (optional)
        $permissionActions = [
            'employees.view' => 'View employee records',
            'employees.create' => 'Create new employees',
            'employees.edit' => 'Edit employee details',
            'employees.delete' => 'Delete employees',
            // Add more mappings as needed
        ];

        return response()->json([
            'success' => false,
            'message' => 'Access denied. You don\'t have permission to perform this action.',
            'timestamp' => now()->toISOString(),
            'code' => 403,
            'error' => [
                'code' => 'PERMISSION_DENIED',
                'details' => "Required permission: {$permission}",
                'action' => $permissionActions[$permission] ?? 'Perform this action',
                'required_permission' => $permission,
                'user_permissions' => $user->permission_slugs
            ]
        ], 403);
    }
}
 5.4 CheckRole
 <?php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CheckRole
{
    public function handle(Request $request, Closure $next, ...$roles): Response
    {
        $user = $request->user();

        if (!$user) {
            return response()->json([
                'success' => false,
                'message' => 'Authentication required. Please log in.',
                'timestamp' => now()->toISOString(),
                'code' => 401,
                'error' => [
                    'code' => 'AUTHENTICATION_REQUIRED',
                    'details' => 'Valid authentication token is required'
                ]
            ], 401);
        }

        // Platform super admin bypasses all role checks
        if ($user->isPlatformSuperAdmin()) {
            return $next($request);
        }

        // Check if user has any of the required roles
        foreach ($roles as $role) {
            if ($user->hasRole($role)) {
                return $next($request);
            }
        }

        // Map role slugs to human-readable names
        $roleNames = $this->getRoleDisplayNames($roles);
        
        return response()->json([
            'success' => false,
            'message' => 'Access denied. You don\'t have the required role access.',
            'timestamp' => now()->toISOString(),
            'code' => 403,
            'error' => [
                'code' => 'ROLE_ACCESS_DENIED',
                'details' => 'Required role(s): ' . implode(', ', $roleNames),
                'required_roles' => $roles,
                'required_roles_display' => $roleNames,
                // Only show user roles in debug mode for security
                'user_roles' => config('app.debug') ? $user->roles->pluck('slug')->toArray() : null,
                'user_roles_display' => config('app.debug') ? $this->getRoleDisplayNames($user->roles->pluck('slug')->toArray()) : null
            ]
        ], 403);
    }

    /**
     * Convert role slugs to human-readable names
     */
    private function getRoleDisplayNames(array $roleSlugs): array
    {
        $roleMapping = [
            'employee' => 'Employee',
            'manager' => 'Manager',
            'hr_manager' => 'HR Manager',
            'company_owner' => 'Company Owner',
            'interviewer' => 'Interviewer',
            'candidate' => 'Candidate',
            'platform_admin' => 'Platform Administrator',
        ];

        return array_map(function ($slug) use ($roleMapping) {
            return $roleMapping[$slug] ?? ucfirst(str_replace('_', ' ', $slug));
        }, $roleSlugs);
    }
}
 5.5 CompanyOwnerMiddleWare
 <?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CompanyOwnerMiddleware
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (!$user) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized: Authentication required',
                'timestamp' => now()->toISOString(),
                'code' => 401,
                'error_code' => 'AUTH_REQUIRED'
            ], 401);
        }

        if ($user->isCompanyOwner()) {
            return $next($request);
        }

        return response()->json([
            'success' => false,
            'message' => 'Forbidden: Company owner access required',
            'timestamp' => now()->toISOString(),
            'code' => 403,
            'error_code' => 'COMPANY_OWNER_REQUIRED'
        ], 403);
    }
}
 CompanyScopeMiddleware
 <?php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CompanyScopeMiddleware
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        
        if (!$user) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized: Authentication required',
                'timestamp' => now()->toISOString(),
                'code' => 401,
                'error_code' => 'AUTH_REQUIRED'
            ], 401);
        }

        // Platform super admin can see all data
        if ($user->isPlatformSuperAdmin()) {
            // Add flag to indicate platform admin
            $request->merge(['_is_platform_admin' => true]);
            return $next($request);
        }

        // For non-platform users, ensure they only access their company data
        $companyId = $user->company_id;
        
        if (!$companyId) {
            return response()->json([
                'success' => false,
                'message' => 'User is not associated with any company',
                'timestamp' => now()->toISOString(),
                'code' => 403,
                'error_code' => 'NO_COMPANY_ASSOCIATION'
            ], 403);
        }
        
        // Add company scope to request for controllers to use
        $request->merge([
            '_current_company_id' => $companyId,
            '_is_platform_admin' => false
        ]);
        
        return $next($request);
    }
}
 EmployeeMiddleware
 <?php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EmployeeMiddleware
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (!$user) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized: Authentication required',
                'timestamp' => now()->toISOString(),
                'code' => 401,
                'error_code' => 'AUTH_REQUIRED'
            ], 401);
        }

        if (!$user->isEmployee()) {
            return response()->json([
                'success' => false,
                'message' => 'Forbidden: Employee access required',
                'timestamp' => now()->toISOString(),
                'code' => 403,
                'error_code' => 'EMPLOYEE_REQUIRED'
            ], 403);
        }

        return $next($request);
    }
}
 InterviewerMiddleware
 <?php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class InterviewerMiddleware
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (!$user) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized: Authentication required',
                'timestamp' => now()->toISOString(),
                'code' => 401,
                'error_code' => 'AUTH_REQUIRED'
            ], 401);
        }

        if (!$user->isInterviewer()) {
            return response()->json([
                'success' => false,
                'message' => 'Forbidden: Interviewer access required',
                'timestamp' => now()->toISOString(),
                'code' => 403,
                'error_code' => 'INTERVIEWER_REQUIRED'
            ], 403);
        }

        return $next($request);
    }
}
 HrManagerMiddleware
 <?php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class HrManagerMiddleware
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (!$user) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized: Authentication required',
                'timestamp' => now()->toISOString(),
                'code' => 401,
                'error_code' => 'AUTH_REQUIRED'
            ], 401);
        }

        if (!$user->isHRManager()) {
            return response()->json([
                'success' => false,
                'message' => 'Forbidden: HR manager access required',
                'timestamp' => now()->toISOString(),
                'code' => 403,
                'error_code' => 'HR_MANAGER_REQUIRED'
            ], 403);
        }

        return $next($request);
    }
}
 ManagerMiddleware
 <?php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class ManagerMiddleware
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (!$user) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized: Authentication required',
                'timestamp' => now()->toISOString(),
                'code' => 401,
                'error_code' => 'AUTH_REQUIRED'
            ], 401);
        }

        if (!$user->isManager()) {
            return response()->json([
                'success' => false,
                'message' => 'Forbidden: Manager access required',
                'timestamp' => now()->toISOString(),
                'code' => 403,
                'error_code' => 'MANAGER_REQUIRED'
            ], 403);
        }

        return $next($request);
    }
}
 PlatformAdminMiddleware
 <?php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class PlatformAdminMiddleware
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (!$user) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized: Authentication required',
                'timestamp' => now()->toISOString(),
                'code' => 401,
                'error_code' => 'AUTH_REQUIRED'
            ], 401);
        }

        if (!$user->isPlatformSuperAdmin()) {
            return response()->json([
                'success' => false,
                'message' => 'Forbidden: Platform administrator access required',
                'timestamp' => now()->toISOString(),
                'code' => 403,
                'error_code' => 'PLATFORM_ADMIN_REQUIRED'
            ], 403);
        }

        return $next($request);
    }
}
 
routes -> api.php
<?php

use App\Http\Controllers\Api\V1\Auth\AuthController;
use App\Http\Controllers\Api\V1\Employee\EmployeeController;
use App\Http\Controllers\Api\V1\Employee\EmployeeProfileController;
use App\Http\Controllers\Api\V1\Candidate\CandidateController;
use App\Http\Controllers\Api\V1\Company\CompanyController;
use App\Http\Controllers\Api\V1\JobPost\JobPostController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| All routes here will automatically have the prefix: /api/v1/
| Example: /api/v1/auth/login
|
*/

// Public authentication routes
Route::prefix('auth')->group(function () {
    Route::post('register', [AuthController::class, 'register'])->name('auth.register');
    Route::post('login', [AuthController::class, 'login'])->name('auth.login');
    Route::post('refresh', [AuthController::class, 'refresh'])->name('auth.refresh');
    Route::post('forgot-password', [AuthController::class, 'sendPasswordResetLink'])->name('auth.forgot-password');
    Route::post('reset-password', [AuthController::class, 'resetPassword'])->name('auth.reset-password');
    Route::post('email/verify', [AuthController::class, 'verifyEmail'])->name('auth.verify-email');
    Route::post('email/resend', [AuthController::class, 'resendVerification'])->name('auth.resend-verification');
});


// Protected routes - Require authentication
Route::middleware(['jwt.verify', 'company.scope'])->group(function ()  {
    // ========== AUTH & PROFILE ROUTES ==========
    Route::prefix('auth')->group(function () {
        Route::post('logout', [AuthController::class, 'logout'])->name('auth.logout');
        Route::get('me', [AuthController::class, 'me'])->name('auth.me');
        Route::put('profile', [AuthController::class, 'updateProfile'])->name('auth.update-profile');
        Route::put('password', [AuthController::class, 'updatePassword'])->name('auth.update-password');
    });

    // ========== COMPANY ROUTES ==========
    // Route::prefix('companies')->group(function () {
    //     // Platform admin routes - full company access
    //     Route::middleware(['platform.admin'])->group(function () {
    //         Route::get('/', [CompanyController::class, 'index'])->name('companies.index');
    //         Route::get('/{company}', [CompanyController::class, 'show'])->name('companies.show');
    //         Route::put('/{company}/status', [CompanyController::class, 'updateStatus'])->name('companies.update-status');
    //         Route::get('/{company}/analytics', [CompanyController::class, 'platformAnalytics'])->name('companies.platform-analytics');
    //     });

    //     // Company owner management routes
    //     Route::middleware(['company.owner'])->group(function () {
    //         Route::put('/my-company', [CompanyController::class, 'updateMyCompany'])->name('companies.update-my-company');
    //         Route::put('/my-company/settings', [CompanyController::class, 'updateMyCompanySettings'])->name('companies.update-my-company-settings');
    //         Route::get('/my-company/subscription', [CompanyController::class, 'myCompanySubscription'])->name('companies.my-company-subscription');
    //     });

    //     // Company dashboard (for all company users)
    //     Route::get('/dashboard', [CompanyController::class, 'dashboard'])
    //         ->middleware('can:view-company-dashboard')
    //         ->name('companies.dashboard');
        
    //     // Get current user's company
    //     Route::get('/my-company', [CompanyController::class, 'myCompany'])
    //         ->middleware('role:employee,manager,hr_manager,company_owner,interviewer')
    //         ->name('companies.my-company');
    // });

    // ========== EMPLOYEE ROUTES ==========
    Route::prefix('employees')->group(function () {
        // List employees (with role-based filtering)
        Route::get('/', [EmployeeController::class, 'getEmployees'])
            ->middleware('permission:employees.view')
            ->name('employees.index');

        // Create employee (HR/Manager/Company Owner)
        Route::post('/', [EmployeeController::class, 'createEmployee'])
            ->middleware('can:create,App\Models\Employee')
            ->name('employees.store');

        // Employee detail routes with policy checks
        Route::prefix('{employee}')->group(function () {
            Route::get('/', [EmployeeController::class, 'getEmployeeDetails'])
                ->middleware('can:view,employee')
                ->name('employees.show');
            
            Route::put('/', [EmployeeController::class, 'updateEmployeeDetails'])
                ->middleware('can:update,employee')
                ->name('employees.update');
            
            Route::delete('/', [EmployeeController::class, 'deleteEmployeeRecord'])
                ->middleware('can:delete,employee')
                ->name('employees.destroy');
            
            // Status management (HR/Company Owner only)
            Route::middleware(['role:hr_manager,company_owner'])->group(function () {
                Route::post('/activate', [EmployeeController::class, 'activate'])->name('employees.activate');
                Route::post('/deactivate', [EmployeeController::class, 'deactivate'])->name('employees.deactivate');
            });
            
            // Invitation (HR/Company Owner only)
            Route::post('/invite', [EmployeeController::class, 'resendInvitation'])
                ->middleware('can:invite-employees')
                ->name('employees.resend-invitation');
        });

        // Bulk operations (HR/Company Owner only)
        Route::prefix('bulk')->middleware(['role:hr_manager,company_owner'])->group(function () {
            Route::post('/invite', [EmployeeController::class, 'bulkInvite'])->name('employees.bulk-invite');
            Route::post('/update-status', [EmployeeController::class, 'bulkUpdateStatus'])->name('employees.bulk-update-status');
        });

        // ========== EMPLOYEE SELF-PROFILE ROUTES ==========
        Route::prefix('profile')->group(function () {
            Route::get('/me', [EmployeeProfileController::class, 'me'])
                ->middleware('role:employee,manager,hr_manager,company_owner,interviewer')
                ->name('employees.profile.me');
            
            Route::put('/me', [EmployeeProfileController::class, 'updateMe'])
                ->middleware('role:employee,manager,hr_manager,company_owner,interviewer')
                ->name('employees.profile.update-me');
            
            Route::put('/me/password', [EmployeeProfileController::class, 'updatePassword'])
                ->middleware('role:employee,manager,hr_manager,company_owner,interviewer')
                ->name('employees.profile.update-password');
        });

        // ========== TEAM MANAGEMENT ROUTES ==========
        Route::prefix('team')->middleware(['role:manager,hr_manager,company_owner'])->group(function () {
            Route::get('/members', [EmployeeController::class, 'teamMembers'])->name('employees.team.members');
            Route::get('/hierarchy', [EmployeeController::class, 'reportingHierarchy'])->name('employees.team.hierarchy');
            Route::get('/reports', [EmployeeController::class, 'directReports'])->name('employees.team.reports');
            Route::get('/performance', [EmployeeController::class, 'teamPerformance'])->name('employees.team.performance');
        });

        // ========== EMPLOYEE DOCUMENTS ==========
        Route::prefix('{employee}/documents')->group(function () {
            Route::get('/', [EmployeeController::class, 'documents'])
                ->middleware('can:view,employee')
                ->name('employees.documents.index');
            
            Route::post('/', [EmployeeController::class, 'storeDocument'])
                ->middleware('can:update,employee')
                ->name('employees.documents.store');
        });

        // ========== EMPLOYEE LEAVE MANAGEMENT ==========
        Route::prefix('{employee}/leave')->group(function () {
            Route::get('/', [EmployeeController::class, 'leaves'])
                ->middleware('can:view,employee')
                ->name('employees.leave.index');
            
            Route::post('/', [EmployeeController::class, 'storeLeave'])
                ->middleware('can:update,employee')
                ->name('employees.leave.store');
            
            // Manager approval routes
            Route::prefix('requests')->middleware(['role:manager,hr_manager,company_owner'])->group(function () {
                Route::get('/pending', [EmployeeController::class, 'pendingLeaveRequests'])->name('employees.leave.pending');
                Route::put('/{request}/approve', [EmployeeController::class, 'approveLeaveRequest'])->name('employees.leave.approve');
                Route::put('/{request}/reject', [EmployeeController::class, 'rejectLeaveRequest'])->name('employees.leave.reject');
            });
        });

        // ========== EMPLOYEE ASSIGNED CANDIDATES ==========
        Route::prefix('{employee}/candidates')->middleware(['role:employee,manager,interviewer,hr_manager,company_owner'])->group(function () {
            Route::get('/', [EmployeeController::class, 'assignedCandidates'])->name('employees.candidates.assigned');
            Route::get('/interviews', [EmployeeController::class, 'upcomingInterviews'])->name('employees.candidates.interviews');
        });
    });

    // ========== CANDIDATE ROUTES ==========
    Route::prefix('candidates')->group(function () {
        // List candidates (role-based filtering)
        Route::get('/', [CandidateController::class, 'index'])
            ->middleware('permission:candidates.view')
            ->name('candidates.index');

        // Create candidate (HR/Manager/Company Owner)
        Route::post('/', [CandidateController::class, 'store'])
            ->middleware('can:create,App\Models\Candidate')
            ->name('candidates.store');

        // Candidate detail routes
        Route::prefix('{candidate}')->group(function () {
            Route::get('/', [CandidateController::class, 'show'])
                ->middleware('can:view,candidate')
                ->name('candidates.show');
            
            Route::put('/', [CandidateController::class, 'update'])
                ->middleware('can:update,candidate')
                ->name('candidates.update');
            
            Route::delete('/', [CandidateController::class, 'destroy'])
                ->middleware('can:delete,candidate')
                ->name('candidates.destroy');
            
            // Assignment routes (Manager/HR/Company Owner)
            Route::middleware(['role:manager,hr_manager,company_owner'])->group(function () {
                Route::post('/assign/{employee}', [CandidateController::class, 'assign'])->name('candidates.assign');
                Route::delete('/assign/{employee}', [CandidateController::class, 'unassign'])->name('candidates.unassign');
            });
            
            // Hiring route (Manager/HR/Company Owner)
            Route::post('/hire', [CandidateController::class, 'hire'])
                ->middleware('can:hire,candidate')
                ->name('candidates.hire');
            
            // Interview routes
            Route::prefix('interview')->group(function () {
                Route::post('/schedule', [CandidateController::class, 'scheduleInterview'])
                    ->middleware('can:assign-interviews')
                    ->name('candidates.interview.schedule');
                
                Route::post('/conduct', [CandidateController::class, 'conductInterview'])
                    ->middleware('can:conduct-interviews')
                    ->name('candidates.interview.conduct');
                
                Route::get('/history', [CandidateController::class, 'interviewHistory'])
                    ->middleware('can:view,candidate')
                    ->name('candidates.interview.history');
            });
        });

        // ========== ASSIGNED CANDIDATES ROUTES ==========
        Route::prefix('assigned')->middleware(['role:employee,manager,interviewer,hr_manager,company_owner'])->group(function () {
            Route::get('/mine', [CandidateController::class, 'myAssignedCandidates'])->name('candidates.assigned.mine');
            Route::get('/upcoming-interviews', [CandidateController::class, 'upcomingInterviews'])->name('candidates.assigned.upcoming-interviews');
        });

        // ========== CANDIDATE SELF-PROFILE ROUTES ==========
        Route::prefix('profile')->middleware(['candidate'])->group(function () {
            Route::get('/me', [CandidateController::class, 'myProfile'])->name('candidates.profile.me');
            Route::put('/me', [CandidateController::class, 'updateMyProfile'])->name('candidates.profile.update-me');
            Route::get('/me/applications', [CandidateController::class, 'myApplications'])->name('candidates.profile.applications');
            Route::post('/me/apply/{job}', [CandidateController::class, 'applyForJob'])->name('candidates.profile.apply');
        });
    });

    // ========== JOB POST ROUTES ==========
    Route::prefix('jobs')->group(function () {
        Route::get('/', [JobPostController::class, 'index'])
            ->middleware('permission:jobs.view')
            ->name('jobs.index');

        Route::post('/', [JobPostController::class, 'store'])
            ->middleware('can:manage-jobs')
            ->name('jobs.store');

        Route::prefix('{job}')->group(function () {
            Route::get('/', [JobPostController::class, 'show'])
                ->middleware('permission:jobs.view')
                ->name('jobs.show');
            
            Route::put('/', [JobPostController::class, 'update'])
                ->middleware('can:manage-jobs')
                ->name('jobs.update');
            
            Route::delete('/', [JobPostController::class, 'destroy'])
                ->middleware('can:manage-jobs')
                ->name('jobs.destroy');
            
            // Publish/Close (HR/Company Owner)
            Route::middleware(['role:hr_manager,company_owner'])->group(function () {
                Route::post('/publish', [JobPostController::class, 'publish'])->name('jobs.publish');
                Route::post('/close', [JobPostController::class, 'close'])->name('jobs.close');
            });
            
            // Candidate applications for job
            Route::get('/applications', [JobPostController::class, 'applications'])
                ->middleware('permission:candidates.view')
                ->name('jobs.applications');
            
            // Apply for job (Candidate only)
            Route::post('/apply', [JobPostController::class, 'apply'])
                ->middleware('candidate')
                ->name('jobs.apply');
        });
    });

    // ========== SEARCH ROUTES ==========
    Route::prefix('search')->group(function () {
        Route::get('/employees', [EmployeeController::class, 'search'])
            ->middleware('permission:employees.view')
            ->name('search.employees');
        
        Route::get('/employees/by-department', [EmployeeController::class, 'byDepartment'])
            ->middleware('permission:employees.view')
            ->name('search.employees-by-department');
        
        Route::get('/employees/by-role', [EmployeeController::class, 'byRole'])
            ->middleware('permission:employees.view')
            ->name('search.employees-by-role');
        
        Route::get('/candidates', [CandidateController::class, 'search'])
            ->middleware('permission:candidates.view')
            ->name('search.candidates');
        
        Route::get('/jobs', [JobPostController::class, 'search'])
            ->middleware('permission:jobs.view')
            ->name('search.jobs');
    });

    // ========== DASHBOARD ROUTES ==========
    // Route::prefix('dashboard')->group(function () {
    //     // Platform admin dashboard
    //     Route::get('/platform', [CompanyController::class, 'platformDashboard'])
    //         ->middleware('platform.admin')
    //         ->name('dashboard.platform');
        
    //     // Company dashboard
    //     Route::get('/company', [CompanyController::class, 'dashboard'])
    //         ->middleware('can:view-company-dashboard')
    //         ->name('dashboard.company');
        
    //     // HR dashboard
    //     Route::get('/hr', [CompanyController::class, 'hrDashboard'])
    //         ->middleware('role:hr_manager,company_owner')
    //         ->name('dashboard.hr');
        
    //     // Manager dashboard
    //     Route::get('/manager', [CompanyController::class, 'managerDashboard'])
    //         ->middleware('role:manager,hr_manager,company_owner')
    //         ->name('dashboard.manager');
        
    //     // Employee dashboard
    //     Route::get('/employee', [CompanyController::class, 'employeeDashboard'])
    //         ->middleware('role:employee,manager,hr_manager,company_owner,interviewer')
    //         ->name('dashboard.employee');
        
    //     // Interviewer dashboard
    //     Route::get('/interviewer', [CompanyController::class, 'interviewerDashboard'])
    //         ->middleware('role:interviewer,manager,hr_manager,company_owner')
    //         ->name('dashboard.interviewer');
    // });

    // ========== ANALYTICS ROUTES ==========
    // Route::prefix('analytics')->group(function () {
    //     // Platform analytics
    //     Route::get('/platform', [CompanyController::class, 'platformAnalytics'])
    //         ->middleware('platform.admin')
    //         ->name('analytics.platform');
        
    //     // Company analytics
    //     Route::get('/company', [CompanyController::class, 'companyAnalytics'])
    //         ->middleware('role:hr_manager,company_owner')
    //         ->name('analytics.company');
        
    //     // Team analytics
    //     Route::get('/team', [CompanyController::class, 'teamAnalytics'])
    //         ->middleware('role:manager,hr_manager,company_owner')
    //         ->name('analytics.team');
        
    //     // Recruitment analytics
    //     Route::get('/recruitment', [CandidateController::class, 'recruitmentAnalytics'])
    //         ->middleware('role:hr_manager,company_owner,manager')
    //         ->name('analytics.recruitment');
    // });

    // ========== REPORTS ROUTES ==========
    Route::prefix('reports')->group(function () {
        // Employee reports
        Route::get('/employees', [EmployeeController::class, 'generateReport'])
            ->middleware('role:hr_manager,company_owner')
            ->name('reports.employees');
        
        // Candidate reports
        Route::get('/candidates', [CandidateController::class, 'generateReport'])
            ->middleware('role:hr_manager,company_owner,manager')
            ->name('reports.candidates');
        
        // Leave reports
        Route::get('/leaves', [EmployeeController::class, 'leaveReport'])
            ->middleware('role:hr_manager,company_owner,manager')
            ->name('reports.leaves');
        
        // Hiring reports
        Route::get('/hiring', [CandidateController::class, 'hiringReport'])
            ->middleware('role:hr_manager,company_owner')
            ->name('reports.hiring');
    });
});

// Fallback for undefined routes
Route::fallback(function () {
    return response()->json([
        'status' => 'error',
        'message' => 'Endpoint not found',
        'timestamp' => now()->toISOString()
    ], 404);
});
