<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Jenssegers\Agent\Agent;

class NewCompanyRegistrationNotification extends Notification implements ShouldQueue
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
        return ['mail', 'database'];
    }

    // Assign specific queue for mail notifications
    public function viaQueues(): array
    {
        return [
            'mail' => 'emails',
            'database' => 'notifications',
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
        $adminPanelUrl = config('app.url') . '/admin/companies/' . $this->company->id;
        $ipAddress = request()->ip();
        $userAgent = request()->userAgent();
        $location = $this->getLocationFromIp($ipAddress);
        $deviceInfo = $this->parseUserAgent($userAgent);

        return (new MailMessage)
            ->subject('🚀 New Company Registration - ' . $this->company->name)
            ->markdown('emails.admin.new-company-registration', [
                'user' => $this->user,
                'company' => $this->company,
                'appName' => $appName,
                'adminPanelUrl' => $adminPanelUrl,
                'registrationDate' => $this->company->createdon?->format('F j, Y \a\t g:i A') ?? now()->format('F j, Y \a\t g:i A'),
                'ipAddress' => $ipAddress,
                'location' => $location,
                'deviceInfo' => $deviceInfo,
                'currentYear' => date('Y'),
            ]);
    }

    /**
     * Get location from IP address
     */
    private function getLocationFromIp(string $ip): string
    {
        if ($ip === '127.0.0.1' || $ip === '::1') {
            return 'Localhost';
        }

        $token = env('IPINFO_API_TOKEN');
        if (!$token) {
            return 'Unknown Location (API token not configured)';
        }

        $url = "https://api.ipinfo.io/lite/{$ip}?token={$token}";

        try {
            $response = @file_get_contents($url);
            if (!$response) {
                return 'Unknown Location';
            }

            $data = json_decode($response, true);
            return $data['country'] ?? 'Unknown Country';
        } catch (\Exception $e) {
            return 'Unknown Location';
        }
    }

    /**
     * Parse user agent for device/browser info
     */
    private function parseUserAgent(string $userAgent): array
    {
        $agent = new Agent();
        $agent->setUserAgent($userAgent);

        return [
            'browser' => $agent->browser() ?? 'Unknown Browser',
            'os'      => $agent->platform() ?? 'Unknown OS',
            'device'  => $agent->device() ?? ($agent->isMobile() ? 'Mobile' : ($agent->isTablet() ? 'Tablet' : 'Desktop')),
        ];
    }

    /**
     * Get the array representation for database storage.
     */
    public function toArray($notifiable): array
    {
        return [
            'type' => 'new_company_registration',
            'title' => 'New Company Registration: ' . $this->company->name,
            'message' => $this->company->name . ' has registered on the platform.',
            'user_id' => $this->user->id,
            'company_id' => $this->company->id,
            'company_name' => $this->company->name,
            'user_email' => $this->user->email,
            'action_url' => '/admin/companies/' . $this->company->id,
            'created_at' => now()->toISOString(),
        ];
    }

    /**
     * Get the database type for the notification.
     */
    public function toDatabase($notifiable): array
    {
        return $this->toArray($notifiable);
    }
}