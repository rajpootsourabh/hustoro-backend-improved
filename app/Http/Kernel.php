<?php

namespace App\Http;

use Illuminate\Foundation\Http\Kernel as HttpKernel;

class Kernel extends HttpKernel
{
    /**
     * The application's global HTTP middleware stack.
     *
     * These middleware are run during every request to your application.
     *
     * @var array<int, class-string|string>
     */
    protected $middleware = [
        // \App\Http\Middleware\TrustHosts::class,
        \App\Http\Middleware\TrustProxies::class,
        \Illuminate\Http\Middleware\HandleCors::class,
        \App\Http\Middleware\PreventRequestsDuringMaintenance::class,
        \App\Http\Middleware\CheckUploadSize::class,
        \Illuminate\Foundation\Http\Middleware\ValidatePostSize::class,
        \App\Http\Middleware\TrimStrings::class,
        \Illuminate\Foundation\Http\Middleware\ConvertEmptyStringsToNull::class,
        \App\Http\Middleware\ForceJsonResponse::class, // Keep this as one of the last global middleware
    ];

    /**
     * The application's route middleware groups.
     *
     * @var array<string, array<int, class-string|string>>
     */
    protected $middlewareGroups = [
        'web' => [
            \App\Http\Middleware\EncryptCookies::class,
            \Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse::class,
            \Illuminate\Session\Middleware\StartSession::class,
            \Illuminate\View\Middleware\ShareErrorsFromSession::class,
            \App\Http\Middleware\VerifyCsrfToken::class,
            \Illuminate\Routing\Middleware\SubstituteBindings::class,
        ],

        'api' => [
            // 'throttle:api',
            \Illuminate\Routing\Middleware\SubstituteBindings::class,
            \App\Http\Middleware\FlushAuditLogs::class,
        ],
    ];

    /**
     * The application's middleware aliases.
     *
     * Aliases may be used instead of class names to conveniently assign middleware to routes and groups.
     *
     * @var array<string, class-string|string>
     */
    protected $middlewareAliases = [
        'auth' => \App\Http\Middleware\Authenticate::class,
        'auth.basic' => \Illuminate\Auth\Middleware\AuthenticateWithBasicAuth::class,
        'auth.session' => \Illuminate\Session\Middleware\AuthenticateSession::class,
        'cache.headers' => \Illuminate\Http\Middleware\SetCacheHeaders::class,
        'can' => \Illuminate\Auth\Middleware\Authorize::class,
        'guest' => \App\Http\Middleware\RedirectIfAuthenticated::class,
        'password.confirm' => \Illuminate\Auth\Middleware\RequirePassword::class,
        'precognitive' => \Illuminate\Foundation\Http\Middleware\HandlePrecognitiveRequests::class,
        'signed' => \App\Http\Middleware\ValidateSignature::class,
        'throttle' => \Illuminate\Routing\Middleware\ThrottleRequests::class,
        'verified' => \Illuminate\Auth\Middleware\EnsureEmailIsVerified::class,
        
        // ========== CUSTOM MIDDLEWARE ==========
        
        // Input formatting middleware
        'camel.to.snake' => \App\Http\Middleware\ConvertCamelToSnake::class,
        
        // Legacy employee management middleware (consider removing if using policies)
        'can.manage.employees' => \App\Http\Middleware\CanManageEmployees::class,
        
        // ========== ROLE-BASED ACCESS CONTROL MIDDLEWARE ==========
        
        // Role checking middleware
        'role' => \App\Http\Middleware\CheckRole::class,
        
        // Permission checking middleware
        'permission' => \App\Http\Middleware\CheckPermission::class,
        
        // Company scope middleware (ensures users only access their company data)
        'company.scope' => \App\Http\Middleware\CompanyScopeMiddleware::class,
        
        // Platform admin middleware (check if user is platform super admin)
        'platform.admin' => \App\Http\Middleware\PlatformAdminMiddleware::class,
        
        // Company owner middleware
        'company.owner' => \App\Http\Middleware\CompanyOwnerMiddleware::class,
        
        // Manager middleware
        'manager' => \App\Http\Middleware\ManagerMiddleware::class,
        
        // HR manager middleware
        'hr.manager' => \App\Http\Middleware\HrManagerMiddleware::class,
        
        // Employee middleware
        'employee' => \App\Http\Middleware\EmployeeMiddleware::class,
        
        // Interviewer middleware
        'interviewer' => \App\Http\Middleware\InterviewerMiddleware::class,
        
        // Candidate middleware
        'candidate' => \App\Http\Middleware\CandidateMiddleware::class,

        'deny' => \App\Http\Middleware\DenyPermissionMiddleware::class,
        
        // JWT middleware (if using JWT auth)
        'jwt.auth' => \Tymon\JWTAuth\Http\Middleware\Authenticate::class,
        'jwt.refresh' => \Tymon\JWTAuth\Http\Middleware\RefreshToken::class,
        'jwt.verify' => \App\Http\Middleware\JwtMiddleware::class,
    ];
}