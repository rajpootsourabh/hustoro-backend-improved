<?php

namespace App\Services\Auth;

use App\Facades\SystemLogger;
use App\Http\Resources\Api\V1\User\UserResource;
use App\Models\Company;
use App\Models\CompanySubscription;
use App\Models\PasswordHistory;
use App\Models\SubscriptionPlan;
use App\Models\User;
use App\Models\UserSecurityLog;
use App\Notifications\NewCompanyRegistrationNotification;
use App\Notifications\WelcomeEmailNotification;
use App\Services\Registration\StageSetupService;
use App\Services\Role\RoleService;
use App\Services\User\UserAccountService;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;

class AuthService
{
    public function __construct(
        private RoleService $roleService,
        private PasswordService $passwordService,
        private RegistrationService $registrationService

    ) {}

    /**
     * Login user and return JWT token with account lockout handling
     */
    public function login(array $credentials): array
    {
        // Step 1: Find user by email
        $user = User::where('email', $credentials['email'])->first();

        if (!$user) {
            // Don't reveal if user exists for security
            throw new \Exception('Invalid credentials');
        }

        // Step 2: Block system users
        if ($user->is_system) {
            throw new \Exception('This account is a system account and cannot be used to sign in.');
        }

        // Step 3: Check if account is already locked
        if ($user->isAccountLocked()) {
            throw new \Exception('Account is temporarily locked. Please try again later or contact administrator.');
        }

        // Step 4: Check if user is active
        if (!$user->is_active) {
            throw new \Exception('Account is deactivated. Please contact administrator.');
        }

        // Step 5: Check if company is active (if user has company)
        if ($user->company_id && (!$user->company->is_active || $user->company->status !== 'approved')) {
            throw new \Exception('Company account is not active');
        }

        // Step 6: Attempt authentication
        $token = auth()->attempt($credentials);

        if (!$token) {
            // Log failed login attempt
            if (class_exists(UserSecurityLog::class)) {
                UserSecurityLog::logEvent($user, 'login_failed', [
                    'ip_address' => request()->ip(),
                    'user_agent' => request()->userAgent(),
                    'failed_attempts' => $user->failed_login_attempts + 1
                ]);
            }

            // Increment failed login attempts
            $user->incrementFailedLoginAttempts();

            // Check if account got locked after this attempt
            if ($user->isAccountLocked()) {
                // Get lockout duration from service
                $lockoutMinutes = $this->passwordService->getSecuritySettings($user)['lockout_duration_minutes'] ?? 15;
                throw new \Exception('Too many failed login attempts. Account has been locked for ' . $lockoutMinutes . ' minutes.');
            }

            // Check remaining attempts
            $maxAttempts = $this->passwordService->getSecuritySettings($user)['max_login_attempts'] ?? 5;
            $remainingAttempts = $maxAttempts - $user->failed_login_attempts;

            if ($remainingAttempts > 0) {
                throw new \Exception('Invalid credentials. ' . $remainingAttempts . ' attempt(s) remaining.');
            } else {
                throw new \Exception('Invalid credentials. Account locked.');
            }
        }

        // Step 7: Login successful - reset failed attempts
        $user->resetFailedLoginAttempts();

        // Step 8: Update last login info
        $user->update([
            'last_login_at' => now(),
            'last_login_ip' => request()->ip(),
        ]);

        // Step 9: Log successful login
        if (class_exists(UserSecurityLog::class)) {
            UserSecurityLog::logEvent($user, 'login_success', [
                'ip_address' => request()->ip(),
                'user_agent' => request()->userAgent()
            ]);
        }

        return $this->respondWithToken($token);
    }

    /**
     * Register a new user and company
     */
    public function register(array $data): User
    {
        return $this->registrationService->registerCompanyAndOwner($data);
    }

    /**
     * Update user password
     */
    public function updatePassword(User $user, array $data): bool
    {
        try {
            Log::info('Updating password for user', ['user_id' => $user->id]);

            // Check if user should force password change
            if ($user->shouldForcePasswordChange()) {
                Log::warning('User should use force password change endpoint', ['user_id' => $user->id]);
                throw new \Exception('Please use the force password change endpoint');
            }

            // Use PasswordService to update password
            $success = $this->passwordService->updatePassword($user, $data);

            if (!$success) {
                throw new \Exception('Failed to update password');
            }

            return true;
        } catch (\Exception $e) {
            Log::error('Failed to update password', [
                'user_id' => $user->id,
                'error' => $e->getMessage()
            ]);

            throw $e;
        }
    }

    /**
     * Logout user
     */
    public function logout(): void
    {
        $user = auth()->user();

        // Log logout event
        if ($user && class_exists(UserSecurityLog::class)) {
            UserSecurityLog::logEvent($user, 'logout', [
                'ip_address' => request()->ip(),
                'user_agent' => request()->userAgent()
            ]);
        }

        auth()->logout();
    }

    /**
     * Refresh JWT token
     */
    public function refresh(): array
    {
        $token = auth()->refresh();
        return $this->respondWithToken($token);
    }

    /**
     * Get token response
     */
    private function respondWithToken(string $token): array
    {
        $user = auth()->user()->load([
            'company',
            'employee', // This will be null for company owners
            'roles.permissions',
        ]);

        // Conditionally load employee details only if user has employee record
        if ($user->employee) {
            $user->load([
                'employee.personalDetails',
                'employee.jobDetails'
            ]);
        }

        return [
            'access_token' => $token,
            'token_type' => 'bearer',
            'expires_in' => auth()->factory()->getTTL() * 60,
            'user' => new UserResource($user),
        ];
    }


    /**
     * Resend verification email
     */
    public function resendVerification(string $email): bool
    {
        try {
            $user = User::where('email', $email)->first();

            if (!$user) {
                return true; // Don't reveal if user exists
            }

            // Implement resend verification logic

            Log::info('Verification email resend requested', [
                'user_id' => $user->id,
                'email' => $email
            ]);

            return true;
        } catch (\Exception $e) {
            Log::error('Failed to resend verification email', [
                'email' => $email,
                'error' => $e->getMessage()
            ]);
            return false;
        }
    }

    /**
     * Send password reset link
     */
    public function sendPasswordResetLink(string $email): bool
    {
        try {
            $user = User::where('email', $email)->first();

            if (!$user) {
                Log::warning('Password reset requested for non-existent email', ['email' => $email]);
                return true; // Return true for security (don't reveal if user exists)
            }

            // Generate reset token
            $token = app('auth.password.broker')->createToken($user);

            // You can implement email sending here
            Log::info('Password reset link generated', [
                'user_id' => $user->id,
                'email' => $email,
                'token' => $token
            ]);

            return true;
        } catch (\Exception $e) {
            Log::error('Failed to send password reset link', [
                'email' => $email,
                'error' => $e->getMessage()
            ]);
            return false;
        }
    }

    /**
     * Reset password with token
     */
    public function resetPassword(array $data): bool
    {
        try {
            // Implement password reset logic
            // This would use Laravel's password reset functionality

            Log::info('Password reset requested', [
                'email' => $data['email'] ?? 'unknown',
                'ip' => request()->ip()
            ]);

            return true;
        } catch (\Exception $e) {
            Log::error('Failed to reset password', [
                'email' => $data['email'] ?? 'unknown',
                'error' => $e->getMessage()
            ]);
            return false;
        }
    }

    /**
     * Verify email
     */
    public function verifyEmail(string $token): bool
    {
        try {
            // Implement email verification logic

            Log::info('Email verification requested', ['token' => $token]);

            return true;
        } catch (\Exception $e) {
            Log::error('Failed to verify email', [
                'token' => $token,
                'error' => $e->getMessage()
            ]);
            return false;
        }
    }

    /**
     * Validate registration data
     */
    private function validateRegistrationData(array $data): void
    {
        $required = [
            'company_name',
            'company_website',
            'phone_number',
            'evaluating_website',
            'email',
            'password',
        ];

        foreach ($required as $field) {
            if (empty($data[$field])) {
                throw new \Exception("Required field '{$field}' is missing or empty");
            }
        }

        // Check stage_type if provided
        if (isset($data['stage_type']) && !in_array($data['stage_type'], ['default', 'custom'])) {
            throw new \Exception("Invalid stage_type. Must be 'default' or 'custom'");
        }

        // Validate custom stages if provided (matching your frontend structure)
        if (($data['stage_type'] ?? 'default') === 'custom' && !empty($data['stages'])) {
            $this->validateCustomStages($data['stages']);
        }

        // Check if company name already exists
        if (Company::where('name', $data['company_name'])->exists()) {
            throw new \Exception('Company name "' . $data['company_name'] . '" already exists');
        }

        // Check if email already exists
        if (User::where('email', $data['email'])->exists()) {
            throw new \Exception('Email "' . $data['email'] . '" is already registered');
        }

        // Use PasswordService to validate password strength
        $this->passwordService->validatePasswordStrength($data['password']);

        Log::info('✅ All validation passed');
    }


    /**
     * Validate custom stages data (matching your frontend structure)
     */
    private function validateCustomStages(array $stages): void
    {
        if (!is_array($stages) || count($stages) === 0) {
            throw new \Exception('Custom stages are required when stage_type is "custom"');
        }

        foreach ($stages as $index => $stage) {
            if (empty($stage['name'])) {
                throw new \Exception("Stage {$index}: Name is required");
            }

            if (isset($stage['type']) && !in_array($stage['type'], ['hiring', 'onboarding', 'offboarding'])) {
                throw new \Exception("Stage {$index}: Invalid type. Must be hiring, onboarding, or offboarding");
            }

            if (!isset($stage['order']) || !is_numeric($stage['order'])) {
                throw new \Exception("Stage {$index}: Order is required and must be a number");
            }

            // Validate documents if provided (matching your frontend structure)
            if (isset($stage['documents']) && is_array($stage['documents'])) {
                foreach ($stage['documents'] as $docIndex => $doc) {
                    if (empty($doc['code'])) {
                        throw new \Exception("Stage {$index}, Document {$docIndex}: code is required");
                    }

                    if (!isset($doc['isRequired']) || !is_bool($doc['isRequired'])) {
                        throw new \Exception("Stage {$index}, Document {$docIndex}: isRequired must be boolean");
                    }

                    if (!isset($doc['order']) || !is_numeric($doc['order'])) {
                        throw new \Exception("Stage {$index}, Document {$docIndex}: order is required and must be a number");
                    }
                }
            }
        }
    }


    /**
     * Assign default trial subscription to company
     */
    private function assignDefaultSubscription(Company $company): void
    {
        try {
            // Get the default/trial subscription plan
            $trialPlan = SubscriptionPlan::where('is_active', true)
                ->where('trial_days', '>', 0)
                ->orderBy('trial_days', 'desc')
                ->first();

            if ($trialPlan) {
                $startsAt = now();
                $endsAt = now()->addDays($trialPlan->trial_days);

                CompanySubscription::create([
                    'company_id' => $company->id,
                    'subscription_plan_id' => $trialPlan->id,
                    'starts_at' => $startsAt,
                    'ends_at' => $endsAt,
                    'status' => 'trial',
                    'auto_renew' => false,
                    'trial_override_days' => null,
                    'metadata' => [
                        'auto_assigned' => true,
                        'trial_plan' => true,
                        'assigned_at' => now()->toISOString()
                    ],
                ]);

                Log::info('Default subscription assigned', [
                    'company_id' => $company->id,
                    'plan_id' => $trialPlan->id,
                    'ends_at' => $endsAt
                ]);
            } else {
                Log::warning('No trial subscription plan found');
            }
        } catch (\Exception $e) {
            Log::error('Failed to assign default subscription', [
                'company_id' => $company->id,
                'error' => $e->getMessage()
            ]);
            // Don't throw exception - subscription failure shouldn't block registration
        }
    }

    /**
     * Assign company owner role to user
     */
    private function assignCompanyOwnerRole(User $user, Company $company): void
    {
        try {
            $success = $this->roleService->assignSystemRole($user, 'company_owner');

            if (!$success) {
                throw new \Exception('Failed to assign company_owner role');
            }

            // Verify the role was assigned
            $user->load('roles');
            if (!$this->roleService->userHasRole($user, 'company_owner')) {
                throw new \Exception('Role assignment verification failed');
            }

            Log::info('✅ Company owner role assigned and verified', [
                'user_id' => $user->id,
                'company_id' => $company->id,
                'roles' => $user->roles->pluck('slug')->toArray()
            ]);
        } catch (\Exception $e) {
            Log::error('❌ Failed to assign company owner role', [
                'user_id' => $user->id,
                'company_id' => $company->id,
                'error' => $e->getMessage()
            ]);
            throw $e; // Re-throw to stop registration
        }
    }

    /**
     * Send registration email notifications with config and queue support
     */
    private function sendRegistrationNotifications(User $user, Company $company): void
    {
        try {
            Log::info('Sending registration notifications...', [
                'user_id' => $user->id,
                'company_id' => $company->id
            ]);

            // Check if email notifications are enabled
            if (!config('notifications.email.enabled', true)) {
                Log::info('Email notifications are disabled, skipping registration notifications');
                return;
            }

            // 1. Send welcome email to the new user (if enabled)
            if (config('notifications.registration.send_welcome_email', true)) {
                $welcomeDelay = config('notifications.registration.welcome_email_delay', 0);

                if ($welcomeDelay > 0) {
                    $user->notify((new WelcomeEmailNotification($user, $company))->delay(now()->addSeconds($welcomeDelay)));
                    Log::info('✅ Welcome email queued with delay', [
                        'email' => $user->email,
                        'delay_seconds' => $welcomeDelay
                    ]);
                } else {
                    $user->notify(new WelcomeEmailNotification($user, $company));
                    Log::info('✅ Welcome email queued', ['email' => $user->email]);
                }
            } else {
                Log::info('Welcome email disabled by configuration');
            }

            // 2. Send notification to admin(s) (if enabled)
            if (config('notifications.registration.send_admin_notification', true)) {
                $adminDelay = config('notifications.registration.admin_notification_delay', 0);
                $this->sendAdminNotification($user, $company, $adminDelay);
            } else {
                Log::info('Admin registration notification disabled by configuration');
            }

            Log::info('✅ All registration notifications queued successfully');
        } catch (\Exception $e) {
            // Don't fail registration if notification queuing fails
            Log::error('Failed to queue registration notifications', [
                'user_id' => $user->id,
                'company_id' => $company->id,
                'error' => $e->getMessage(),
                'error_trace' => $e->getTraceAsString()
            ]);
        }
    }

    /**
     * Send notification to admin about new registration with config support
     */
    private function sendAdminNotification(User $user, Company $company, int $delay = 0): void
    {
        try {
            // Check if admin notifications are enabled
            $sendAdminNotification = config('notification.registration.send_admin_notification', true);
            if (!$sendAdminNotification) {
                Log::info('Admin notification disabled by configuration', [
                    'user_id' => $user->id,
                    'company_id' => $company->id
                ]);
                return;
            }

            // Use configured delay if not explicitly provided
            $notificationDelay = $delay > 0 ? $delay : config('notification.registration.admin_notification_delay', 0);

            // Get admin users (platform super admins)
            $adminUsers = User::whereHas('roles', function ($query) {
                $query->where('slug', 'platform_super_admin');
            })->where('is_active', true)
                ->get();

            if ($adminUsers->isEmpty()) {
                // If no admin users found, send to configured admin email from multiple sources
                $adminEmail = $this->getAdminEmailFallback();

                if ($adminEmail && filter_var($adminEmail, FILTER_VALIDATE_EMAIL)) {
                    $notification = new NewCompanyRegistrationNotification($user, $company);

                    if ($notificationDelay > 0) {
                        $notification = $notification->delay(now()->addSeconds($notificationDelay));
                    }

                    Notification::route('mail', $adminEmail)->notify($notification);
                    Log::info('✅ Admin notification queued to fallback admin email', [
                        'email' => $adminEmail,
                        'delay_seconds' => $notificationDelay,
                        'source' => 'fallback_config',
                        'user_id' => $user->id,
                        'company_id' => $company->id
                    ]);
                } else {
                    Log::warning('No admin users found and no valid admin email configured', [
                        'configured_email' => $adminEmail,
                        'user_id' => $user->id,
                        'company_id' => $company->id
                    ]);

                    // Try system email as last resort
                    $this->sendToSystemEmail($user, $company, $notificationDelay);
                }
            } else {
                $notification = new NewCompanyRegistrationNotification($user, $company);

                if ($notificationDelay > 0) {
                    $notification = $notification->delay(now()->addSeconds($notificationDelay));
                }

                Notification::send($adminUsers, $notification);
                Log::info('✅ Admin notification queued to admin users', [
                    'admin_count' => $adminUsers->count(),
                    'delay_seconds' => $notificationDelay,
                    'admin_emails' => $adminUsers->pluck('email')->toArray(),
                    'user_id' => $user->id,
                    'company_id' => $company->id
                ]);
            }
        } catch (\Exception $e) {
            Log::error('Failed to queue admin notification', [
                'user_id' => $user->id,
                'company_id' => $company->id,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);

            // Send error alert to admin
            $this->sendErrorAlert($e, $user, $company);
        }
    }

    /**
     * Get admin email from multiple configuration sources with fallback
     */
    private function getAdminEmailFallback(): ?string
    {
        // Try multiple configuration sources in order of preference
        $adminEmail = config('notification.admin.email');

        if (empty($adminEmail) || !filter_var($adminEmail, FILTER_VALIDATE_EMAIL)) {
            $adminEmail = config('mail.admin_email');
        }

        if (empty($adminEmail) || !filter_var($adminEmail, FILTER_VALIDATE_EMAIL)) {
            $adminEmail = config('notification.registration.admin_email_fallback');
        }

        if (empty($adminEmail) || !filter_var($adminEmail, FILTER_VALIDATE_EMAIL)) {
            $adminEmail = env('MAIL_ADMIN_EMAIL');
        }

        return !empty($adminEmail) && filter_var($adminEmail, FILTER_VALIDATE_EMAIL) ? $adminEmail : null;
    }

    /**
     * Send to system email as last resort fallback
     */
    private function sendToSystemEmail(User $user, Company $company, int $delay): void
    {
        try {
            $systemEmail = config('mail.from.address');

            // Only use if it's not the default example email
            if ($systemEmail && $systemEmail !== 'hello@example.com' && filter_var($systemEmail, FILTER_VALIDATE_EMAIL)) {
                $notification = new NewCompanyRegistrationNotification($user, $company);

                if ($delay > 0) {
                    $notification = $notification->delay(now()->addSeconds($delay));
                }

                Notification::route('mail', $systemEmail)->notify($notification);

                Log::warning('Admin notification sent to system email as fallback', [
                    'email' => $systemEmail,
                    'delay_seconds' => $delay,
                    'user_id' => $user->id,
                    'company_id' => $company->id,
                    'reason' => 'No admin users and no admin email configured'
                ]);
            }
        } catch (\Exception $e) {
            Log::error('Failed to send to system email fallback', [
                'user_id' => $user->id,
                'company_id' => $company->id,
                'error' => $e->getMessage()
            ]);
        }
    }

    /**
     * Send error alert to system admin
     */
    private function sendErrorAlert(\Exception $e, User $user, Company $company): void
    {
        try {
            $adminEmail = $this->getAdminEmailFallback();

            if ($adminEmail && filter_var($adminEmail, FILTER_VALIDATE_EMAIL)) {
                Mail::raw(
                    "❌ Notification System Error\n\n" .
                        "Failed to send admin notification for new registration\n\n" .
                        "Error: " . $e->getMessage() . "\n" .
                        "User ID: " . $user->id . "\n" .
                        "User Email: " . $user->email . "\n" .
                        "Company ID: " . $company->id . "\n" .
                        "Company Name: " . $company->name . "\n" .
                        "Time: " . now()->toDateTimeString(),
                    function ($message) use ($adminEmail) {
                        $message->to($adminEmail)
                            ->subject('❌ Notification System Error - ' . config('app.name'));
                    }
                );

                Log::info('Error alert sent to admin email', [
                    'admin_email' => $adminEmail,
                    'error_type' => get_class($e)
                ]);
            }
        } catch (\Exception $mailException) {
            // Log but don't throw to avoid hiding original error
            Log::critical('Failed to send error alert email', [
                'original_error' => $e->getMessage(),
                'mail_error' => $mailException->getMessage(),
                'original_trace' => $e->getTraceAsString()
            ]);
        }
    }
}
