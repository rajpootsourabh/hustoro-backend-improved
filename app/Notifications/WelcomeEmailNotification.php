<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class WelcomeEmailNotification extends Notification implements ShouldQueue
{
    use Queueable;

    /**
     * Number of times the notification may be attempted.
     */
    public $tries = 3;

    /**
     * The number of seconds the job can run before timing out.
     */
    public $timeout = 30;

    protected $user;
    protected $company;

    /**
     * Create a new notification instance.
     */
    public function __construct($user, $company)
    {
        $this->user = $user;
        $this->company = $company;

        // Get values from config
        $this->tries = config('notifications.tries', 3);
        $this->timeout = config('notifications.timeout', 30);
    }

    /**
     * Get the notification's delivery channels.
     */
    public function via($notifiable): array
    {
        return ['mail'];
    }

    // Assign specific queue for mail notifications
    public function viaQueues(): array
    {
        return [
            'mail' => 'emails',
        ];
    }

    // Define backoff intervals for retries
    public function backoff(): array
    {
        return config('notifications.backoff', [10, 30, 60]);
    }

    /**
     * Get the mail representation of the notification.
     */
    public function toMail($notifiable): MailMessage
    {
        $appName = config('app.name', 'Our Platform');
        $supportEmail = config('mail.support_email', 'support@example.com');
        $adminEmail = config('mail.admin_email', 'admin@example.com');
        $trialDays = $this->getTrialDays();

        return (new MailMessage)
            ->subject('Welcome to ' . $appName . ' - Your Account is Ready!')
            ->markdown('emails.welcome', [
                'user' => $this->user,
                'company' => $this->company,
                'appName' => $appName,
                'supportEmail' => $supportEmail,
                'adminEmail' => $adminEmail,
                'trialDays' => $trialDays,
                'loginUrl' => config('app.url') . '/login',
                'dashboardUrl' => config('app.url') . '/dashboard',
                'currentYear' => date('Y'),
                'registrationDate' => $this->company->createdon?->format('F j, Y') ?? now()->format('F j, Y'),
            ]);
    }

    /**
     * Get trial days from subscription
     */
    private function getTrialDays(): int
    {
        try {
            $subscription = $this->company->subscriptions()->latest()->first();
            if ($subscription && $subscription->status === 'trial' && $subscription->ends_at) {
                return now()->diffInDays($subscription->ends_at);
            }
        } catch (\Exception $e) {
            // Fallback to default
        }
        
        return config('subscription.default_trial_days', 14);
    }

    /**
     * Get the array representation of the notification.
     */
    public function toArray($notifiable): array
    {
        return [
            'type' => 'welcome_email',
            'user_id' => $this->user->id,
            'company_id' => $this->company->id,
            'company_name' => $this->company->name,
            'user_email' => $this->user->email,
        ];
    }
}