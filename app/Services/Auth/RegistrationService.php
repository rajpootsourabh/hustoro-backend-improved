<?php

namespace App\Services\Auth;

use App\Models\Company;
use App\Models\User;
use App\Services\Notification\NotificationService;
use App\Services\Registration\StageSetupService;
use App\Services\Role\RoleService;
use App\Services\Subscription\SubscriptionService;
use App\Services\User\UserAccountService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;


class RegistrationService
{
    public function __construct(
        private UserAccountService $userAccountService,
        private StageSetupService $stageSetupService,
        private RegistrationValidationService $validationService,
        private SubscriptionService $subscriptionService,
        private NotificationService $notificationService,
        private RoleService $roleService
    ) {}

    public function registerCompanyAndOwner(array $data): User
    {
        DB::beginTransaction();

        try {
            Log::info('=== STARTING REGISTRATION PROCESS ===', $data);

            // Step 1: Validate registration data
            $this->validationService->validateRegistrationData($data);

            // Step 2: Create Company
            $company = $this->createCompany($data);

            // Step 3: Create User (Company Owner)
            $user = $this->createCompanyOwner($data, $company);

            // Step 4: Setup Company Stages
            $this->setupCompanyStages($company, $data, $user);

            // Step 5: Post-registration setup
            $this->postRegistrationSetup($company, $user);

            DB::commit();

            // Step 6: Send notifications (outside transaction)
            $this->notificationService->sendRegistrationNotifications($user, $company);

            return $user->load(['company', 'roles.permissions']);
        } catch (\Exception $e) {
            DB::rollBack();
            throw new \Exception('Registration failed: ' . $e->getMessage());
        }
    }

    private function createCompany(array $data): Company
    {
        Log::info('Creating company...');

        $companyData = [
            'name' => $data['company_name'],
            'website' => $data['company_website'],
            'size' => $data['company_size'] ?? null,
            'phone_number' => $data['phone_number'],
            'company_description' => $data['company_description'] ?? null,
            'evaluating_website' => $data['evaluating_website'],
            'status' => 'approved',
            'is_active' => true,
        ];

        $company = Company::create($companyData);
        Log::info('✅ Company created successfully', ['company_id' => $company->id]);

        return $company;
    }

    private function createCompanyOwner(array $data, Company $company): User
    {
        Log::info('Creating user...');

        $userResult = $this->userAccountService->createOrUpdateUserAccount(
            [
                'email' => $data['email'],
                'password' => $data['password'],
                'first_name' => $data['first_name'] ?? "Company",
                'last_name' => $data['last_name'] ?? "Owner",
            ],
            'company_owner',
            null,
            null,
            [
                'company_id' => $company->id,
                'created_by' => null,
                'send_welcome_email' => false,
                'force_password_reset' => false,
                'is_active' => true,
            ]
        );

        $user = $userResult['user'];

        Log::info('✅ User created successfully', [
            'user_id' => $user->id,
            'email' => $user->email,
            'role_assigned' => $userResult['role_assigned']
        ]);

        // Update company created_by and updated_by
        $company->update([
            'created_by' => $user->id,
            'updated_by' => $user->id,
        ]);

        return $user;
    }

    private function setupCompanyStages(Company $company, array $data, User $user): void
    {
        Log::info('Setting up company stages...');

        $stageType = $data['stage_type'] ?? 'default';
        $customStages = $data['stages'] ?? null;

        $stageResult = $this->stageSetupService->setupCompanyStages(
            $company,
            $stageType,
            $customStages,
            $user->id
        );

        Log::info('✅ Company stages created', [
            'type' => $stageResult['type'],
            'count' => $stageResult['stage_count'],
            'stages' => $stageResult['stages']
        ]);
    }

    private function postRegistrationSetup(Company $company, User $user): void
    {
        Log::info('Performing post-registration setup...');

        // Assign subscription
        $this->subscriptionService->assignDefaultSubscription($company);

        // Verify role assignment
        $this->verifyRoleAssignment($user, $company);

        Log::info('✅ Post-registration setup completed');
    }

    private function verifyRoleAssignment(User $user, Company $company): void
    {
        try {
            $user->load('roles');

            // Verify user has company_owner role
            if (!$this->roleService->userHasRole($user, 'company_owner')) {
                Log::warning('User does not have company_owner role, attempting to assign', [
                    'user_id' => $user->id,
                    'current_roles' => $user->roles->pluck('slug')->toArray()
                ]);

                $assigned = $this->roleService->assignSystemRole($user, 'company_owner');

                if (!$assigned) {
                    throw new \Exception('Failed to assign company_owner role');
                }

                Log::info('Company owner role assigned during verification', [
                    'user_id' => $user->id,
                    'company_id' => $company->id
                ]);
            } else {
                Log::info('Company owner role already assigned', [
                    'user_id' => $user->id,
                    'company_id' => $company->id
                ]);
            }
        } catch (\Exception $e) {
            Log::error('Failed to verify role assignment', [
                'user_id' => $user->id,
                'company_id' => $company->id,
                'error' => $e->getMessage()
            ]);
            // Don't throw - role verification failure is logged but doesn't block registration
        }
    }
}
