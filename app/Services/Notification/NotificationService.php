<?php

namespace App\Services\Notification;

use App\Models\Company;
use App\Models\User;
use App\Notifications\NewCompanyRegistrationNotification;
use App\Notifications\WelcomeEmailNotification;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;

class NotificationService
{
    public function sendRegistrationNotifications(User $user, Company $company): void
    {
        try {
            if (!$this->isEmailNotificationsEnabled()) {
                Log::info('Email notifications are disabled, skipping registration notifications');
                return;
            }

            $this->sendWelcomeEmail($user, $company);
            $this->sendAdminNotification($user, $company);

            Log::info('✅ All registration notifications queued successfully');
        } catch (\Exception $e) {
            Log::error('Failed to queue registration notifications', [
                'user_id' => $user->id,
                'company_id' => $company->id,
                'error' => $e->getMessage()
            ]);
        }
    }

    private function isEmailNotificationsEnabled(): bool
    {
        return Config::get('notifications.email.enabled', true);
    }

    private function sendWelcomeEmail(User $user, Company $company): void
    {
        if (!Config::get('notifications.registration.send_welcome_email', true)) {
            Log::info('Welcome email disabled by configuration');
            return;
        }

        $welcomeDelay = Config::get('notifications.registration.welcome_email_delay', 0);
        $notification = new WelcomeEmailNotification($user, $company);

        if ($welcomeDelay > 0) {
            $notification->delay(now()->addSeconds($welcomeDelay));
        }

        $user->notify($notification);

        Log::info('Welcome email queued', [
            'email' => $user->email,
            'delay_seconds' => $welcomeDelay
        ]);
    }

    private function sendAdminNotification(User $user, Company $company): void
    {
        if (!Config::get('notifications.registration.send_admin_notification', true)) {
            Log::info('Admin registration notification disabled by configuration');
            return;
        }

        $delay = Config::get('notifications.registration.admin_notification_delay', 0);
        $notification = new NewCompanyRegistrationNotification($user, $company);

        if ($delay > 0) {
            $notification->delay(now()->addSeconds($delay));
        }

        $adminUsers = $this->getAdminUsers();

        if ($adminUsers->isEmpty()) {
            $this->sendToFallbackEmail($user, $company, $delay);
        } else {
            Notification::send($adminUsers, $notification);
            Log::info('Admin notification queued', [
                'admin_count' => $adminUsers->count(),
                'delay_seconds' => $delay
            ]);
        }
    }

    private function getAdminUsers(): \Illuminate\Support\Collection
    {
        return User::whereHas('roles', function ($query) {
            $query->where('slug', 'platform_super_admin');
        })
            ->where('is_active', true)
            ->get();
    }

    private function sendToFallbackEmail(User $user, Company $company, int $delay): void
    {
        $adminEmail = $this->getAdminEmail();

        if ($adminEmail) {
            $notification = new NewCompanyRegistrationNotification($user, $company);

            if ($delay > 0) {
                $notification->delay(now()->addSeconds($delay));
            }

            Notification::route('mail', $adminEmail)->notify($notification);

            Log::warning('Admin notification sent to fallback email', [
                'email' => $adminEmail,
                'reason' => 'No admin users found'
            ]);
        }
    }

    private function getAdminEmail(): ?string
    {
        $sources = [
            'notification.admin.email',
            'mail.admin_email',
            'notification.registration.admin_email_fallback',
            'mail.from.address',
            'MAIL_ADMIN_EMAIL'
        ];

        foreach ($sources as $source) {
            $email = Config::get($source, env($source));
            if ($email && filter_var($email, FILTER_VALIDATE_EMAIL) && $email !== 'hello@example.com') {
                return $email;
            }
        }

        return null;
    }
}
