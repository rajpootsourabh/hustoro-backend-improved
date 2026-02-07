<?php

namespace App\Console;

use App\Models\AuditLog;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Console\Kernel as ConsoleKernel;

class Kernel extends ConsoleKernel
{
    /**
     * The Artisan commands provided by your application.
     *
     * @var array
     */
    protected $commands = [
        \App\Console\Commands\ManagePasswordSecuritySettings::class,
    ];

    /**
     * Define the application's command schedule.
     */
    protected function schedule(Schedule $schedule): void
    {
        // $schedule->command('inspire')->hourly();

        // You can add scheduled tasks for security settings if needed
        // Example: Check password expiry daily
        // $schedule->command('security:check-password-expiry')->daily();

        // Clean old audit logs daily
        $schedule->command('model:prune', [
            '--model' => [AuditLog::class],
        ])->daily();

        // Cleanup temporary uploads every hour
        $schedule->command('uploads:cleanup')->hourly();

        // Or daily at 3 AM
        // $schedule->command('uploads:cleanup')->dailyAt('03:00');
    }

    /**
     * Register the commands for the application.
     */
    protected function commands(): void
    {
        $this->load(__DIR__ . '/Commands');

        require base_path('routes/console.php');
    }
}
