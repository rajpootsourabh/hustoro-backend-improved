<?php

use App\Facades\SystemLogger;
use App\Http\Controllers\Api\V1\Auth\AuthController;
use App\Http\Controllers\Api\V1\Employee\EmployeeController;
use App\Http\Controllers\Api\V1\Employee\EmployeeProfileController;
use App\Http\Controllers\Api\V1\Candidate\CandidateController;
use App\Http\Controllers\Api\V1\Company\CompanyController;
use App\Http\Controllers\Api\V1\Company\CompanyStageController;
use App\Http\Controllers\Api\V1\FileController;
use App\Http\Controllers\Api\V1\JobPost\JobApplicationController;
use App\Http\Controllers\Api\V1\JobPost\JobPostController;
use App\Http\Controllers\Api\V1\SignedFileController;
use App\Http\Controllers\Api\V1\TimeOff\TimeOffController;
use App\Http\Controllers\Api\V1\UploadController;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Route;


// Public routes (no auth required)
Route::get('company-stages/available-documents', [CompanyStageController::class, 'getAvailableDocuments']);
Route::get('company-stages/types', [CompanyStageController::class, 'getStageTypes']);

// Public authentication routes
Route::prefix('auth')->group(function () {
    Route::post('register', [AuthController::class, 'register'])->name('auth.register');
    Route::post('login', [AuthController::class, 'login'])->name('auth.login');
    Route::post('refresh', [AuthController::class, 'refresh'])->name('auth.refresh');
    Route::post('forgot-password', [AuthController::class, 'sendPasswordResetLink'])->name('auth.forgot-password');
    Route::post('reset-password', [AuthController::class, 'resetPassword'])->name('auth.reset-password');
    Route::post('email/verify', [AuthController::class, 'verifyEmail'])->name('auth.verify-email');
    Route::post('email/resend', [AuthController::class, 'resendVerification'])->name('auth.resend-verification');
});

// Route::get('/test-logger', function () {
//     // Clear previous test logs (optional)
//     // \App\Models\SystemErrorLog::truncate();

//     // Test basic log
//     SystemLogger::log('Test log message', 'info', ['test' => true]);

//     // Test error with notification
//     try {
//         throw new \Exception('Test exception for logger - ' . now()->toDateTimeString());
//     } catch (\Exception $e) {
//         SystemLogger::logError($e, ['test' => true]);
//     }

//     // Test admin alert
//     SystemLogger::logAdminAlert(
//         'Test admin alert - ' . now()->toDateTimeString(),
//         'No action required',
//         ['test' => true]
//     );

//     // Check database
//     $logs = \App\Models\SystemErrorLog::latest()->limit(3)->get();
//     $logSummary = $logs->map(function($log) {
//         return [
//             'id' => $log->id,
//             'level' => $log->level,
//             'category' => $log->category,
//             'message' => substr($log->message, 0, 50) . '...',
//             'created_at' => $log->created_at->format('Y-m-d H:i:s')
//         ];
//     });

//     return response()->json([
//         'status' => 'logs_sent',
//         'time' => now()->toDateTimeString(),
//         'database_logs_count' => \App\Models\SystemErrorLog::count(),
//         'recent_logs' => $logSummary,
//         'email_enabled' => config('logging.system_logger.email.enabled'),
//         'admin_email' => config('mail.admin_email'),
//         'queue_connection' => config('queue.default')
//     ]);
// });



// Protected routes - Require authentication
Route::middleware(['jwt.verify', 'company.scope'])->group(function () {

    // <<==================== AUTH & PROFILE ROUTES ===================>>
    Route::prefix('auth')->group(function () {
        Route::post('logout', [AuthController::class, 'logout'])->name('auth.logout');
        Route::get('me', [AuthController::class, 'me'])->name('auth.me');
        // Route::put('profile', [AuthController::class, 'updateProfile'])->name('auth.update-profile');

        // Update password - ALL authenticated users can do this
        Route::put('password', [AuthController::class, 'updatePassword'])->name('auth.update-password');
        Route::put('password/force-change', [AuthController::class, 'forceChangePassword'])->name('auth.force-change-password');

        // Security information
        Route::get('security/info', [AuthController::class, 'getPasswordSecurityInfo'])->name('auth.security-info');
        Route::get('security/logs', [AuthController::class, 'getSecurityLogs'])->name('auth.security-logs');

        // // Account management (admin)
        // Route::put('users/{user}/unlock', [AuthController::class, 'unlockAccount'])->name('auth.unlock-account');
        // // Logout other sessions
        // Route::post('logout-other-sessions', [AuthController::class, 'logoutOtherSessions'])
        //     ->middleware('auth:api')
        //     ->name('auth.logout-other-sessions');
    });


    // <<==================== COMPANY STAGES MANAGEMENT ROUTES ===================>>
    Route::prefix('company-stages')->group(function () {
        Route::get('/', [CompanyStageController::class, 'getCompanyStages'])
            ->middleware('role:company_owner')
            ->name('company-stages.index');

        Route::post('/', [CompanyStageController::class, 'createStage'])
            ->middleware('role:company_owner')
            ->name('company-stages.store');

        Route::post('/reorder', [CompanyStageController::class, 'reorderStages'])
            ->middleware('role:company_owner')
            ->name('company-stages.reorder');

        Route::prefix('{stage}')->group(function () {
            Route::get('/', [CompanyStageController::class, 'getStage'])
                ->middleware('role:company_owner')
                ->name('company-stages.show');

            Route::put('/', [CompanyStageController::class, 'updateStage'])
                ->middleware('role:company_owner')
                ->name('company-stages.update');

            Route::delete('/', [CompanyStageController::class, 'deleteStage'])
                ->middleware('role:company_owner')
                ->name('company-stages.destroy');

            Route::get('/documents', [CompanyStageController::class, 'getStageDocuments'])
                ->middleware('role:company_owner')
                ->name('company-stages.documents');
        });
    });


    // <<==================== EMPLOYEE ROUTES ====================>>
    Route::prefix('employees')->group(function () {
        // List employees - Company Owner (read all), Manager (team), Employee (self)
        Route::get('/', [EmployeeController::class, 'getEmployeeList'])
            ->middleware('role:platform_super_admin,company_owner,manager,employee')
            ->name('employees.index');

        // Create employee - Platform Admin, Company Owner AND Manager can create
        Route::post('/', [EmployeeController::class, 'createEmployee'])
            ->middleware('role:company_owner,manager')
            ->name('employees.store');

        // Get, Update, Reset Password routes for specific employee 
        Route::prefix('{employee}')->group(function () {
            // View a specific employee - Follows policy rules 
            Route::get('/', [EmployeeController::class, 'getEmployeeById'])
                ->middleware('can:view,employee')
                ->name('employees.show');

            // Update a specific employee - Platform Admin/Company Owner/Manager can update based on policies
            Route::put('/', [EmployeeController::class, 'updateEmployeeDetails'])
                ->middleware('can:update,employee')
                ->name('employees.update');

            // Reset password - Manager can reset team passwords, Platform Admin/Company Owner can reset any
            Route::post('/reset-password', [EmployeeController::class, 'resetPassword'])
                ->middleware('can:resetPassword,employee')
                ->name('employees.reset-password');
        });


        // <<==================== EMPLOYEE SELF-PROFILE ROUTES ====================>>
        Route::prefix('profile')->group(function () {
            // All authenticated employees can view/update their own profile
            Route::get('/me', [EmployeeProfileController::class, 'me'])
                ->middleware('role:employee,manager,company_owner')
                ->name('employees.profile.me');

            Route::put('/me', [EmployeeProfileController::class, 'updateMe'])
                ->middleware('role:employee,manager,company_owner')
                ->name('employees.profile.update-me');
        });

        // <<==================== TEAM MANAGEMENT ROUTES (Manager only) =================>>
        Route::prefix('team')->middleware('role:manager')->group(function () {
            Route::get('/members', [EmployeeController::class, 'teamMembers'])
                ->name('employees.team.members');
            Route::get('/hierarchy', [EmployeeController::class, 'reportingHierarchy'])
                ->name('employees.team.hierarchy');
            Route::get('/organization-chart', [EmployeeController::class, 'organizationChart'])
                ->name('employees.team.organization-chart');
        });
    });


    // <<==================== ✅ JOB APPLICATION ROUTES ===================>>
    Route::prefix('applications')->group(function () {
        // Get all applications across all jobs (with filtering)
        Route::get('/', [JobApplicationController::class, 'index'])
            ->middleware('role:company_owner,manager,employee')
            ->name('applications.index');

        // Get application statistics
        Route::get('/statistics', [JobApplicationController::class, 'statistics'])
            ->middleware('role:company_owner,manager,employee')
            ->name('applications.statistics');

        Route::prefix('{application}')->group(function () {
            // Get specific application details
            Route::get('/', [JobApplicationController::class, 'show'])
                ->middleware('role:company_owner,manager,employee')
                ->name('applications.show');

            // Update application details
            Route::put('/', [JobApplicationController::class, 'update'])
                ->middleware('role:company_owner,manager,employee')
                ->name('applications.update');

            // Move application to next stage
            Route::post('/move-stage', [JobApplicationController::class, 'moveStage'])
                ->middleware('role:company_owner,manager,employee')
                ->name('applications.move-stage');

            // Reject application
            Route::post('/reject', [JobApplicationController::class, 'reject'])
                ->middleware('role:company_owner,manager,employee')
                ->name('applications.reject');
        });
    });


    // <<==================== ✅ CANDIDATE ROUTES ===================>>
    Route::prefix('candidates')->group(function () {
        // List candidates - Company Owner (read-only), Manager/Employee can view assigned
        Route::get('/', [CandidateController::class, 'index'])
            ->middleware('role:company_owner,manager,employee')
            ->name('candidates.index');

        // Search candidates
        Route::get('/search', [CandidateController::class, 'search'])
            ->middleware('role:company_owner,manager,employee')
            ->name('candidates.search');

        // Candidate detail routes
        Route::prefix('{candidate}')->group(function () {
            // View candidate - Follows policies (Company Owner read-only, assigned employees can view)
            Route::get('/', [CandidateController::class, 'show'])
                ->middleware('role:company_owner,candidate,manager,employee')
                ->name('candidates.show');

            // Update candidate - Platform Admin/Manager/Employee can update based on policies
            Route::put('/', [CandidateController::class, 'update'])
                ->middleware('role:company_owner')
                ->name('candidates.update');

            // Delete candidate - Only Platform Admin can delete
            Route::delete('/', [CandidateController::class, 'destroy'])
                ->middleware('role:platform_super_admin,company_owner')
                ->name('candidates.destroy');

            // Assign candidate to employee
            Route::post('/assign/{employee}', [CandidateController::class, 'assign'])
                ->middleware('role:company_owner')
                ->name('candidates.assign');
        });

        // <<==================== ASSIGNED CANDIDATES ROUTES =================>>
        Route::prefix('assigned')->middleware('role:manager,employee')->group(function () {
            Route::get('/mine', [CandidateController::class, 'myAssignedCandidates'])
                ->name('candidates.assigned.mine');
        });
    });


    // <<==================== ✅ JOB POST ROUTES ===================>> 
    Route::prefix('jobs')->group(function () {
        // Job posts CRUD
        Route::get('/', [JobPostController::class, 'index'])
            ->middleware('role:company_owner,manager,employee')
            ->name('jobs.index');

        Route::post('/', [JobPostController::class, 'createJobPost'])
            ->middleware('role:company_owner,manager,employee')
            ->name('jobs.store');

        // Get job with statistics
        Route::get('/list-with-stats', [JobPostController::class, 'getJobsWithStats'])
            ->middleware('role:company_owner,manager,employee')
            ->name('jobs.stats');

        // Search job posts
        Route::get('/search', [JobPostController::class, 'search'])
            ->middleware('role:company_owner,manager,employee,candidate')
            ->name('jobs.search');

        // Job-specific routes
        Route::prefix('{job}')->group(function () {
            // Get job details
            Route::get('/', [JobPostController::class, 'show'])
                ->middleware('role:company_owner,manager,employee,candidate')
                ->name('jobs.show');

            // Update job
            Route::put('/', [JobPostController::class, 'update'])
                ->middleware('role:company_owner,manager')
                ->name('jobs.update');

            // Delete job
            Route::delete('/', [JobPostController::class, 'destroy'])
                ->middleware('role:company_owner,manager')
                ->name('jobs.destroy');

            // Publish job
            Route::post('/publish', [JobPostController::class, 'publish'])
                ->middleware('role:company_owner,manager')
                ->name('jobs.publish');

            // Duplicate job
            Route::post('/duplicate', [JobPostController::class, 'duplicate'])
                ->middleware('role:company_owner,manager')
                ->name('jobs.duplicate');

            // Job applications (separate controller)
            Route::get('/applications', [JobApplicationController::class, 'getJobApplications'])
                ->middleware('role:company_owner,manager,employee')
                ->name('jobs.applications');

            // Apply for job (separate controller)
            Route::post('/apply', [JobApplicationController::class, 'apply'])
                ->middleware('role:company_owner, manager, employee')
                ->name('jobs.apply');
        });
    });

    // <<==================== TIME-OFF ROUTES ===================>>
    // Route::prefix('timeoff')->group(function () {
    //     // Apply for time-off - Employees/Managers can apply, Company Owner CANNOT
    //     Route::post('/', [TimeOffController::class, 'store'])
    //         ->middleware('role:employee,manager')
    //         ->name('timeoff.store');

    //     // View own time-off requests
    //     Route::get('/my-requests', [TimeOffController::class, 'myRequests'])
    //         ->middleware('role:employee,manager,company_owner')
    //         ->name('timeoff.my-requests');

    //     // View team time-off requests (Manager only)
    //     Route::get('/team-requests', [TimeOffController::class, 'teamRequests'])
    //         ->middleware('role:manager')
    //         ->name('timeoff.team-requests');

    //     // Approve/Reject time-off - Manager can approve, Platform Admin CANNOT
    //     Route::prefix('{request}')->group(function () {
    //         Route::post('/approve', [TimeOffController::class, 'approve'])
    //             ->middleware('role:manager')
    //             ->name('timeoff.approve');

    //         Route::post('/reject', [TimeOffController::class, 'reject'])
    //             ->middleware('role:manager')
    //             ->name('timeoff.reject');
    //     });
    // });

    // <<==================== SEARCH ROUTES ===================>>
    Route::prefix('search')->group(function () {
        // Route::get('/employees', [EmployeeController::class, 'search'])
        //     ->middleware('role:company_owner,manager,employee')
        //     ->name('search.employees');

        Route::get('/candidates', [CandidateController::class, 'search'])
            ->middleware('role:company_owner,manager,employee')
            ->name('search.candidates');

        Route::get('/jobs', [JobPostController::class, 'search'])
            ->middleware('role:company_owner,manager,employee,candidate')
            ->name('search.jobs');
    });

    // <<==================== COMPANY ROUTES ===================>>
    // Route::prefix('company')->group(function () {
    //     // View company - Company Owner can view settings
    //     Route::get('/', [CompanyController::class, 'show'])
    //         ->middleware('role:company_owner')
    //         ->name('company.show');

    //     // Update company - Company Owner can update
    //     Route::put('/', [CompanyController::class, 'update'])
    //         ->middleware('role:company_owner')
    //         ->name('company.update');

    //     // Analytics - Company Owner can view
    //     Route::get('/analytics', [CompanyController::class, 'analytics'])
    //         ->middleware('role:company_owner')
    //         ->name('company.analytics');

    //     // Generate document links - Company Owner can generate
    //     Route::post('/candidates/{candidate}/generate-document-link', [CompanyController::class, 'generateDocumentLink'])
    //         ->middleware('role:company_owner')
    //         ->name('company.generate-document-link');

    //     // View filled documents - Company Owner can view
    //     Route::get('/candidates/{candidate}/filled-documents', [CompanyController::class, 'viewFilledDocuments'])
    //         ->middleware('role:company_owner')
    //         ->name('company.view-filled-documents');
    // });

    // <<==================== PLATFORM ADMIN ROUTES ===================>>
    // Route::prefix('platform')->middleware('role:platform_super_admin')->group(function () {
    //     // Company management
    //     Route::prefix('companies')->group(function () {
    //         Route::get('/', [CompanyController::class, 'platformIndex'])
    //             ->name('platform.companies.index');

    //         Route::post('/', [CompanyController::class, 'platformStore'])
    //             ->name('platform.companies.store');

    //         Route::prefix('{company}')->group(function () {
    //             Route::get('/', [CompanyController::class, 'platformShow'])
    //                 ->name('platform.companies.show');

    //             Route::put('/', [CompanyController::class, 'platformUpdate'])
    //                 ->name('platform.companies.update');

    //             Route::delete('/', [CompanyController::class, 'platformDestroy'])
    //                 ->name('platform.companies.destroy');

    //             Route::post('/activate', [CompanyController::class, 'platformActivate'])
    //                 ->name('platform.companies.activate');

    //             Route::post('/deactivate', [CompanyController::class, 'platformDeactivate'])
    //                 ->name('platform.companies.deactivate');
    //         });
    //     });

    //     // <<==================== USER MANAGEMENT ===================>>
    //     Route::prefix('users')->group(function () {
    //         Route::get('/', [AuthController::class, 'platformIndex'])
    //             ->name('platform.users.index');

    //         Route::prefix('{user}')->group(function () {
    //             Route::get('/', [AuthController::class, 'platformShow'])
    //                 ->name('platform.users.show');

    //             Route::put('/', [AuthController::class, 'platformUpdate'])
    //                 ->name('platform.users.update');

    //             Route::delete('/', [AuthController::class, 'platformDestroy'])
    //                 ->name('platform.users.destroy');
    //         });
    //     });

    //     // <<==================== SYSTEM STATS ROUTE ===================>>
    //     Route::get('/system-stats', [CompanyController::class, 'systemStats'])
    //         ->name('platform.system-stats');
    // });

    // Upload routes
    Route::prefix('uploads')->group(function () {
        Route::post('/temp', [UploadController::class, 'uploadTemporary']);
        Route::get('/limits', [UploadController::class, 'getUploadLimits']);
    });
});

// Signed URL routes
Route::prefix('files')->group(function () {
    // Generate signed URLs (requires auth)
    Route::middleware(['jwt.verify'])->group(function () {
        Route::post('/signed/temp', [SignedFileController::class, 'generateTemporarySignedUrl']);
        Route::post('/signed/public', [SignedFileController::class, 'generatePublicSignedUrl']);
        Route::post('/signed/private', [SignedFileController::class, 'generatePrivateSignedUrl']);
    });

    // Serve signed files (no auth required - URL itself is the auth)
    Route::get('/signed/{signature}', [SignedFileController::class, 'serveSigned'])
        ->name('api.v1.files.signed');
});

// Fallback for undefined routes
Route::fallback(function () {
    return response()->json([
        'status' => 'error',
        'message' => 'Endpoint not found',
        'timestamp' => now()->toISOString()
    ], 404);
});
