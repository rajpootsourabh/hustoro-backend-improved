<?php

return [
    /*
    |--------------------------------------------------------------------------
    | PERMISSION MATRIX - Simple High-Level Permissions
    |--------------------------------------------------------------------------
    |
    | Manager is dynamic: Any Employee with associates gets manager permissions
    | Company Owner: Read-only access, cannot apply time-off or reject candidates
    | Platform Admin: Full CRUD except cannot apply leave, move candidates, or approve/reject leave
    | All roles: Can update own password
    |
    */

    // ========== BASIC PERMISSIONS (ALL ROLES) ==========
    'basic_permissions' => [
        'update_own_password' => [
            'platform_super_admin',
            'company_owner', 
            'manager',
            'employee',
            'candidate'
        ],
    ],

    // ========== EMPLOYEE PERMISSIONS ==========
    'employee_permissions' => [
        // Profile
        'view_own_profile' => ['employee', 'manager', 'company_owner'],
        'update_own_profile' => ['employee', 'manager', 'company_owner'],
        
        // Time-off
        'apply_for_timeoff' => ['employee', 'manager'],
        'view_own_timeoff' => ['employee', 'manager', 'company_owner'],
        
        // Jobs
        'create_jobs' => ['employee', 'manager', 'company_owner'],
        
        // Candidates
        'add_candidates' => ['employee', 'manager', 'company_owner'],
        'view_assigned_candidates' => ['employee', 'manager', 'company_owner'],
        'move_assigned_candidates' => ['employee', 'manager', 'company_owner'],
        'comment_on_candidates' => ['employee', 'manager', 'company_owner'],
        'add_reviews' => ['employee', 'manager', 'company_owner'],
        'schedule_interviews' => ['employee', 'manager', 'company_owner'],
        'send_emails' => ['employee', 'manager', 'company_owner'],
        'reject_assigned_candidates' => ['employee', 'manager'],
    ],

    // ========== MANAGER PERMISSIONS (Inherits Employee permissions + these) ==========
    'manager_permissions' => [
        // Team Management
        'view_team_members' => ['manager'],
        'update_team_members' => ['manager'],
        'update_team_passwords' => ['manager'],
        'create_employee' => ['manager', 'company_owner'], // ADDED: Manager can create employees
        
        // Note: All employee_permissions automatically apply to manager
    ],

    // ========== COMPANY OWNER PERMISSIONS ==========
    'company_owner_permissions' => [
        // Read-only access
        'read_all_employees' => ['company_owner'],
        'read_all_candidates' => ['company_owner'],
        'read_company_data' => ['company_owner'],
        
        // Allowed actions
        'create_jobs' => ['company_owner'],
        'add_candidates' => ['company_owner'],
        'move_candidates' => ['company_owner'],
        'generate_document_links' => ['company_owner'],
        'view_filled_documents' => ['company_owner'],
        'create_employee' => ['company_owner'],
        'update_employee' => ['company_owner'],
        'delete_employee' => ['company_owner', 'platform_super_admin'],
        
        // DENIED actions (not listed here means not allowed)
        // 'apply_timeoff' => NOT ALLOWED
        // 'reject_candidates' => NOT ALLOWED
    ],

    // ========== CANDIDATE PERMISSIONS ==========
    'candidate_permissions' => [
        'view_own_profile' => ['candidate'],
        'update_own_profile' => ['candidate'],
        'apply_for_jobs' => ['candidate'],
        'view_application_status' => ['candidate'],
        'view_own_documents' => ['candidate'],
    ],

    // ========== PLATFORM ADMIN PERMISSIONS ==========
    'platform_admin_permissions' => [
        // Full CRUD
        'full_crud_companies' => ['platform_super_admin'],
        'full_crud_employees' => ['platform_super_admin'],
        'full_crud_candidates' => ['platform_super_admin'],
        'full_crud_jobs' => ['platform_super_admin'],
        'full_crud_roles' => ['platform_super_admin'],
        'full_crud_system_data' => ['platform_super_admin'],
        
        // Delete operations
        'deactivate_companies' => ['platform_super_admin'],
        'delete_companies' => ['platform_super_admin'],
        'deactivate_employees' => ['platform_super_admin'],
        'delete_employees' => ['platform_super_admin'],
        'delete_candidates' => ['platform_super_admin'],
        
        // DENIED actions (not listed here means not allowed)
        // 'apply_leave' => NOT ALLOWED
        // 'move_candidates' => NOT ALLOWED
        // 'approve_leave' => NOT ALLOWED
        // 'reject_leave' => NOT ALLOWED
    ],

    // ========== SPECIAL RULES ==========
    'special_rules' => [
        // Manager permissions apply only while employee has associates
        // If no associates exist, they behave as regular Employee
        
        // Company Owner: Cannot apply time-off (self or others)
        // Company Owner: Cannot reject candidates
        
        // Platform Admin: Cannot apply leave
        // Platform Admin: Cannot move candidates in hiring stages
        // Platform Admin: Cannot approve or reject leave
    ],
];