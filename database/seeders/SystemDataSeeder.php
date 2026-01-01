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
                'description' => 'Full platform access across all companies. Cannot apply leave, move candidates, or approve/reject leave.',
                'scope' => 'platform',
                'is_system_role' => true,
            ]
        ];

        // Company-level roles
        $companyRoles = [
            [
                'name' => 'Company Owner',
                'slug' => 'company_owner', 
                'description' => 'Read-only access to all company data. Can create jobs, add candidates, move candidates. Cannot apply time-off or reject candidates.',
                'scope' => 'company',
                'is_system_role' => true,
            ],
            [
                'name' => 'Manager',
                'slug' => 'manager',
                'description' => 'Dynamic role: Any Employee with associates gets manager permissions. Inherits all Employee permissions plus team management. Can create new employees.',
                'scope' => 'company',
                'is_system_role' => false, // This is a dynamic role
            ],
            [
                'name' => 'Employee',
                'slug' => 'employee',
                'description' => 'Regular employee. Can view/update profile, apply time-off, create jobs, add candidates, manage assigned candidates.',
                'scope' => 'company',
                'is_system_role' => true,
            ],
            [
                'name' => 'Candidate',
                'slug' => 'candidate',
                'description' => 'Job candidate. Can view/update profile, apply for jobs, view application status and documents.',
                'scope' => 'company',
                'is_system_role' => true,
            ]
        ];

        // Create roles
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

        // Sync permissions from config
        $this->command->info('Syncing permissions from config to database...');
        $results = RoleCapabilities::syncPermissionsFromConfig();
        
        $this->command->info("✓ Created/Updated {$results['created']} permissions");
        
        if (!empty($results['errors'])) {
            foreach ($results['errors'] as $error) {
                $this->command->error($error);
            }
        }
        
        // Add special note about dynamic manager
        $this->command->info("\n=== IMPORTANT: DYNAMIC MANAGER ROLE ===");
        $this->command->info("• Manager is NOT a fixed role");
        $this->command->info("• Any Employee automatically gains Manager permissions when they have associates");
        $this->command->info("• If no associates exist, they behave as regular Employee");
        $this->command->info("• Manager inherits all Employee permissions");
        
        DB::statement('SET FOREIGN_KEY_CHECKS=1;');
        
        // Display role capabilities summary
        $this->displayRoleCapabilities();
    }

    private function displayRoleCapabilities()
    {
        $this->command->info("\n=== ROLE CAPABILITIES SUMMARY ===");
        
        $roles = Role::all();
        foreach ($roles as $role) {
            $this->command->info("\n{$role->name} ({$role->slug}):");
            $this->command->info("  Description: {$role->description}");
            
            // Get permissions for this role
            $permissions = Permission::whereHas('roles', function ($query) use ($role) {
                $query->where('slug', $role->slug);
            })->get();
            
            $this->command->info("  Total Permissions: " . $permissions->count());
            
            // Group by module
            $modules = $permissions->groupBy('module');
            foreach ($modules as $module => $modulePermissions) {
                $this->command->info("  {$module}: " . $modulePermissions->count() . " permissions");
            }
        }
        
        // Display dynamic manager example
        $this->command->info("\n=== DYNAMIC MANAGER EXAMPLE ===");
        $this->command->info("Employee with associates gets these additional permissions:");
        
        // Get manager-specific permissions
        $managerPermissions = Permission::whereHas('roles', function ($query) {
            $query->where('slug', 'manager');
        })->get();
        
        foreach ($managerPermissions as $permission) {
            $this->command->info("  • {$permission->description}");
        }
        
        // Show role hierarchy
        $this->command->info("\n=== ROLE HIERARCHY & RESTRICTIONS ===");
        $this->command->info("1. Platform Super Admin:");
        $this->command->info("   - CAN: Full CRUD on all entities");
        $this->command->info("   - CANNOT: Apply leave, Move candidates, Approve/reject leave");
        
        $this->command->info("\n2. Company Owner:");
        $this->command->info("   - CAN: Read all data, Create jobs, Add candidates, Move candidates");
        $this->command->info("   - CANNOT: Apply time-off, Reject candidates");
        
        $this->command->info("\n3. Manager (Dynamic):");
        $this->command->info("   - Gets all Employee permissions PLUS:");
        $this->command->info("   - View team members, Update team passwords");
        $this->command->info("   - Only active when employee has associates");
        
        $this->command->info("\n4. Employee:");
        $this->command->info("   - View/update own profile");
        $this->command->info("   - Apply time-off, View own time-off");
        $this->command->info("   - Create jobs, Add candidates");
        $this->command->info("   - Manage assigned candidates only");
        
        $this->command->info("\n5. Candidate:");
        $this->command->info("   - View/update own profile");
        $this->command->info("   - Apply for jobs");
        $this->command->info("   - View application status and documents");
        
        $this->command->info("\n=== COMMON PERMISSIONS ===");
        $this->command->info("• All roles: Can update own password");
    }
}