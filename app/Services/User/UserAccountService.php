<?php

namespace App\Services\User;

use App\Models\User;
use App\Models\Candidate;
use App\Models\Employee;
use App\Services\Auth\PasswordService;
use App\Services\Role\RoleService;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\DB;

class UserAccountService
{
    public function __construct(
        private RoleService $roleService,
        private PasswordService $passwordService
    ) {}

    /**
     * Create or update user account for a candidate/employee
     * 
     * @param array $data User data
     * @param string $roleType 'candidate', 'employee', 'manager', etc.
     * @param int|null $linkedId Candidate ID or Employee ID to link
     * @param string|null $linkedType 'candidate' or 'employee' (optional if no link)
     * @param array $options Additional options
     * @return array
     */
    public function createOrUpdateUserAccount(
        array $data,
        string $roleType,
        ?int $linkedId = null,
        ?string $linkedType = null, // Make this nullable
        array $options = []
    ): array {
        DB::beginTransaction();

        try {
            $defaultOptions = [
                'send_welcome_email' => true,
                'force_password_reset' => true,
                'is_active' => true,
                'created_by' => null,
                'updated_by' => null,
                'company_id' => null,
            ];

            $options = array_merge($defaultOptions, $options);

            // Step 1: Check if user already exists
            $user = $this->findExistingUser($data['email']);
            $isNewUser = !$user;

            if ($isNewUser) {
                // Create new user
                $user = $this->createNewUser($data, $options);
                Log::info('New user account created', [
                    'user_id' => $user->id,
                    'email' => $user->email,
                    'role_type' => $roleType
                ]);
            } else {
                // Update existing user
                $user = $this->updateExistingUser($user, $data, $options);
                Log::info('Existing user account updated', [
                    'user_id' => $user->id,
                    'email' => $user->email,
                    'role_type' => $roleType
                ]);
            }

            // Step 2: Assign role based on roleType
            $this->assignRole($user, $roleType);

            // Step 3: Link to candidate or employee record (only if both parameters provided)
            if ($linkedId && $linkedType) {
                $this->linkToEntity($user, $linkedId, $linkedType);
            }

            // Step 4: Handle notifications
            if ($options['send_welcome_email']) {
                $this->sendWelcomeNotification($user, $roleType, $isNewUser, $options);
            }

            DB::commit();

            return [
                'success' => true,
                'user' => $user,
                'is_new_user' => $isNewUser,
                'role_assigned' => $roleType,
                'linked_to' => $linkedId && $linkedType ? [
                    'id' => $linkedId,
                    'type' => $linkedType
                ] : null,
            ];
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Failed to create/update user account', [
                'email' => $data['email'] ?? 'unknown',
                'role_type' => $roleType,
                'error' => $e->getMessage()
            ]);

            throw new \Exception('Failed to create user account: ' . $e->getMessage());
        }
    }

    /**
     * Find existing user by email
     */
    private function findExistingUser(string $email): ?User
    {
        return User::where('email', $email)->first();
    }

    /**
     * Create new user
     */
    private function createNewUser(array $data, array $options): User
    {
        $password = $data['password'] ?? $this->passwordService->generateTemporaryPassword();

        $userData = [
            'company_id' => $options['company_id'],
            'email' => $data['email'],
            'first_name' => $data['first_name'] ?? '',
            'last_name' => $data['last_name'] ?? '',
            'password' => Hash::make($password),
            'is_active' => $options['is_active'],
            'created_by' => $options['created_by'],
            'createdon' => now(),
            'modifiedon' => now(),
        ];

        $user = User::create($userData);

        // Store generated password for notification
        if (!isset($data['password'])) {
            $user->temp_password = $password;
        }

        return $user;
    }

    /**
     * Update existing user
     */
    private function updateExistingUser(User $user, array $data, array $options): User
    {
        $updateData = [];

        if (isset($data['first_name'])) {
            $updateData['first_name'] = $data['first_name'];
        }

        if (isset($data['last_name'])) {
            $updateData['last_name'] = $data['last_name'];
        }

        if (isset($data['password'])) {
            $updateData['password'] = Hash::make($data['password']);
        }

        if (isset($options['company_id'])) {
            $updateData['company_id'] = $options['company_id'];
        }

        if (!empty($updateData)) {
            $updateData['modifiedon'] = now();
            $user->update($updateData);
        }

        return $user;
    }

    /**
     * Assign role to user
     */
    private function assignRole(User $user, string $roleType): void
    {
        // Map role types to role slugs
        $roleMap = [
            'candidate' => 'candidate',
            'employee' => 'employee',
            'manager' => 'manager',
            'company_owner' => 'company_owner',
            'platform_super_admin' => 'platform_super_admin',
        ];

        if (!isset($roleMap[$roleType])) {
            throw new \Exception("Invalid role type: {$roleType}");
        }

        $roleSlug = $roleMap[$roleType];

        // Use RoleService to assign role
        $success = $this->roleService->assignSystemRole($user, $roleSlug);

        if (!$success) {
            throw new \Exception("Failed to assign role: {$roleSlug}");
        }

        Log::info('Role assigned to user via RoleService', [
            'user_id' => $user->id,
            'role_slug' => $roleSlug
        ]);
    }

    /**
     * Link user to candidate or employee
     */
    private function linkToEntity(User $user, int $entityId, string $entityType): void
    {
        switch ($entityType) {
            case 'candidate':
                $candidate = Candidate::find($entityId);
                if ($candidate) {
                    $candidate->update(['user_id' => $user->id]);
                    Log::info('User linked to candidate', [
                        'user_id' => $user->id,
                        'candidate_id' => $entityId
                    ]);
                }
                break;

            case 'employee':
                $employee = Employee::find($entityId);
                if ($employee) {
                    $employee->update(['user_id' => $user->id]);
                    Log::info('User linked to employee', [
                        'user_id' => $user->id,
                        'employee_id' => $entityId
                    ]);
                }
                break;

            default:
                throw new \Exception("Invalid entity type: {$entityType}");
        }
    }

    /**
     * Send welcome notification
     */
    private function sendWelcomeNotification(
        User $user,
        string $roleType,
        bool $isNewUser,
        array $options
    ): void {
        // In a real application, you would dispatch a job here
        // For now, we'll just log it

        Log::info('Welcome notification should be sent', [
            'user_id' => $user->id,
            'email' => $user->email,
            'role_type' => $roleType,
            'is_new_user' => $isNewUser,
            'has_temp_password' => isset($user->temp_password),
            'force_password_reset' => $options['force_password_reset']
        ]);

        // You would typically dispatch a job like:
        // SendWelcomeEmailJob::dispatch($user, $roleType, $isNewUser, $options);
    }

    /**
     * Create user account for company registration (simplified version)
     * This is specifically for company owner registration
     */
    public function createCompanyOwnerUser(
        array $data,
        int $companyId,
        ?int $createdBy = null
    ): array {
        return $this->createOrUpdateUserAccount(
            $data,
            'company_owner',
            null, // No linked entity
            null, // No linked type
            [
                'company_id' => $companyId,
                'created_by' => $createdBy,
                'send_welcome_email' => false,
                'force_password_reset' => false,
                'is_active' => true,
            ]
        );
    }

    /**
     * Special method for converting candidate to employee account
     * This transitions a candidate account to employee account
     */
    public function convertCandidateToEmployee(
        Candidate $candidate,
        array $employeeData,
        int $createdBy
    ): array {
        DB::beginTransaction();

        try {
            // Get or create user account
            if ($candidate->user_id) {
                $user = User::find($candidate->user_id);

                // Update user with employee email if different
                if (isset($employeeData['email']) && $employeeData['email'] !== $user->email) {
                    $user->update(['email' => $employeeData['email']]);
                }
            } else {
                // Create new user account
                $result = $this->createOrUpdateUserAccount([
                    'email' => $employeeData['email'] ?? $candidate->email,
                    'first_name' => $employeeData['first_name'] ?? $candidate->first_name,
                    'last_name' => $employeeData['last_name'] ?? $candidate->last_name,
                ], 'employee', $candidate->id, 'candidate', [
                    'company_id' => $employeeData['company_id'],
                    'created_by' => $createdBy,
                    'send_welcome_email' => true,
                ]);

                $user = $result['user'];
            }

            // Update candidate status
            $candidate->update([
                'status' => 'hired',
                'updated_by' => $createdBy,
            ]);

            DB::commit();

            return [
                'success' => true,
                'user' => $user,
                'candidate' => $candidate,
                'conversion_type' => $candidate->user_id ? 'existing_account' : 'new_account'
            ];
        } catch (\Exception $e) {
            DB::rollBack();
            throw $e;
        }
    }

    /**
     * Create user account for existing candidate (when candidate already exists)
     */
    public function createUserForExistingCandidate(
        Candidate $candidate,
        array $userData = [],
        int $createdBy
    ): array {
        return $this->createOrUpdateUserAccount([
            'email' => $candidate->email,
            'first_name' => $candidate->first_name,
            'last_name' => $candidate->last_name,
            'password' => $userData['password'] ?? null,
        ], 'candidate', $candidate->id, 'candidate', [
            'company_id' => $candidate->company_id,
            'created_by' => $createdBy,
            'send_welcome_email' => true,
        ]);
    }

    /**
     * Create user account for existing employee
     */
    public function createUserForExistingEmployee(
        Employee $employee,
        array $userData = [],
        int $createdBy
    ): array {
        return $this->createOrUpdateUserAccount([
            'email' => $employee->personal_email,
            'first_name' => $employee->first_name,
            'last_name' => $employee->last_name,
            'password' => $userData['password'] ?? null,
        ], 'employee', $employee->id, 'employee', [
            'company_id' => $employee->company_id,
            'created_by' => $createdBy,
            'send_welcome_email' => true,
        ]);
    }

    /**
     * Update user role (e.g., promote employee to manager)
     */
    public function updateUserRole(int $userId, string $newRoleType): array
    {
        DB::beginTransaction();

        try {
            $user = User::find($userId);
            if (!$user) {
                throw new \Exception('User not found');
            }

            $this->assignRole($user, $newRoleType);

            DB::commit();

            return [
                'success' => true,
                'user' => $user,
                'new_role' => $newRoleType
            ];
        } catch (\Exception $e) {
            DB::rollBack();
            throw $e;
        }
    }

    /**
     * Reset user password
     */
    public function resetUserPassword(string $email, bool $sendEmail = true): array
    {
        $user = User::where('email', $email)->first();

        if (!$user) {
            throw new \Exception('User not found');
        }

        $newPassword = $this->passwordService->generateTemporaryPassword($user);
        $user->update([
            'password' => Hash::make($newPassword),
            'modifiedon' => now(),
        ]);

        // Store temp password for email
        $user->temp_password = $newPassword;

        if ($sendEmail) {
            $this->sendPasswordResetNotification($user);
        }

        return [
            'success' => true,
            'user' => $user,
            'new_password' => $sendEmail ? null : $newPassword, // Don't expose password if email sent
        ];
    }

    /**
     * Send password reset notification
     */
    private function sendPasswordResetNotification(User $user): void
    {
        Log::info('Password reset notification should be sent', [
            'user_id' => $user->id,
            'email' => $user->email
        ]);

        // Dispatch password reset email job
        // SendPasswordResetEmailJob::dispatch($user);
    }
}
