<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            // Add password-related columns
            $table->timestamp('password_changed_at')->nullable()->after('password');
            $table->unsignedSmallInteger('failed_login_attempts')->default(0)->after('last_login_at');
            $table->timestamp('account_locked_until')->nullable()->after('failed_login_attempts');
            $table->boolean('force_password_change')->default(false)->after('account_locked_until');
            $table->timestamp('last_password_reset_at')->nullable()->after('force_password_change');
            $table->json('security_settings')->nullable()->after('last_password_reset_at');
            
            // Add indexes
            $table->index('password_changed_at');
            $table->index('account_locked_until');
            $table->index('force_password_change');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn([
                'password_changed_at',
                'failed_login_attempts',
                'account_locked_until',
                'force_password_change',
                'last_password_reset_at',
                'security_settings'
            ]);
        });
    }
};