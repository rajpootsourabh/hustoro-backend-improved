<?php

namespace App\Http\Controllers\Api\V1\JobPost;

use App\Http\Controllers\Api\V1\BaseController;
use App\Http\Requests\Api\V1\JobPost\ApplyJobRequest;
use App\Http\Requests\Api\V1\JobPost\UpdateApplicationRequest;
use App\Http\Requests\Api\V1\JobPost\MoveApplicationStageRequest;
use App\Http\Resources\Api\V1\JobPost\JobApplicationResource;
use App\Http\Resources\Api\V1\JobPost\JobApplicationCollection;
use App\Http\Resources\Api\V1\JobPost\JobPostResource;
use App\Models\JobPost;
use App\Models\JobApplication;
use App\Models\CompanyStage;
use App\Services\JobPost\JobApplicationService;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class JobApplicationController extends BaseController
{
    private JobApplicationService $jobApplicationService;

    public function __construct(JobApplicationService $jobApplicationService)
    {
        $this->jobApplicationService = $jobApplicationService;
    }

    /**
     * Get applications for a specific job post
     * GET /api/v1/jobs/{jobId}/applications
     */
    public function getJobApplications(Request $request, $jobId): JsonResponse
    {
        try {
            $user = Auth::user();

            $job = JobPost::where('company_id', $user->company_id)
                ->find($jobId);

            if (!$job) {
                return $this->notFoundResponse('Job post not found');
            }

            $query = JobApplication::where('job_post_id', $jobId)
                ->with([
                    'candidate',
                    'currentStage',
                    'interviews',
                    'reviews',
                    'comments',
                    'communications'
                ]);

            // Apply filters
            $filters = $this->applyApplicationFilters($query, $request);

            // Sort options
            $sortBy = $request->get('sort_by', 'applied_at');
            $sortOrder = $request->get('sort_order', 'desc');
            $query->orderBy($sortBy, $sortOrder);

            // Pagination
            $perPage = $request->get('per_page', 15);
            $applications = $query->paginate($perPage);

            // Get available filters for UI
            $availableFilters = $this->getApplicationFilterOptions($jobId);

            // Get application statistics for this job
            $jobStats = $this->getJobApplicationStats($jobId, $user->company_id);

            $collection = new JobApplicationCollection($applications);

            return $this->successResponse(
                $collection,
                'Job applications retrieved successfully',
                200,
                [
                    'job' => new JobPostResource($job),
                    'filter_options' => $availableFilters,
                    'filters_applied' => $filters,
                    'job_stats' => $jobStats,
                ]
            );
        } catch (\Exception $e) {
            Log::error('Failed to get job applications', [
                'user_id' => Auth::id(),
                'job_id' => $jobId,
                'error' => $e->getMessage()
            ]);
            return $this->errorResponse('Failed to retrieve job applications', 500);
        }
    }

    /**
     * Get all applications across all jobs (with filtering)
     * GET /api/v1/applications
     */
    public function index(Request $request): JsonResponse
    {
        try {
            $user = Auth::user();

            $query = JobApplication::whereHas('jobPost', function ($q) use ($user) {
                $q->where('company_id', $user->company_id);
            })
                ->with(['candidate', 'jobPost', 'currentStage', 'interviews'])
                ->orderBy('applied_at', 'desc');

            // Apply filters
            $filters = $this->applyApplicationFilters($query, $request);

            $perPage = $request->get('per_page', 15);
            $applications = $query->paginate($perPage);

            // Create collection
            $collection = new JobApplicationCollection($applications);

            // Get filter stats for UI
            $filterStats = $this->getApplicationFilterStats($user->company_id);

            return $this->successResponse(
                $collection,
                'Applications retrieved successfully',
                200,
                [
                    'filter_stats' => $filterStats,
                    'filters_applied' => $filters,
                ]
            );
        } catch (\Exception $e) {
            Log::error('Failed to get applications', [
                'user_id' => Auth::id(),
                'error' => $e->getMessage()
            ]);
            return $this->errorResponse('Failed to retrieve applications', 500);
        }
    }

    /**
     * Get application filter statistics for UI
     */
    private function getApplicationFilterStats($companyId): array
    {
        try {
            return [
                'status_counts' => JobApplication::whereHas('jobPost', function ($q) use ($companyId) {
                    $q->where('company_id', $companyId);
                })
                    ->select('status', DB::raw('count(*) as count'))
                    ->groupBy('status')
                    ->pluck('count', 'status')
                    ->toArray(),
                'stage_counts' => JobApplication::whereHas('jobPost', function ($q) use ($companyId) {
                    $q->where('company_id', $companyId);
                })
                    ->whereNotNull('current_stage_name')
                    ->select('current_stage_name', DB::raw('count(*) as count'))
                    ->groupBy('current_stage_name')
                    ->pluck('count', 'current_stage_name')
                    ->toArray(),
                'source_counts' => JobApplication::whereHas('jobPost', function ($q) use ($companyId) {
                    $q->where('company_id', $companyId);
                })
                    ->whereNotNull('source')
                    ->select('source', DB::raw('count(*) as count'))
                    ->groupBy('source')
                    ->orderBy('count', 'desc')
                    ->limit(10)
                    ->pluck('count', 'source')
                    ->toArray(),
            ];
        } catch (\Exception $e) {
            Log::error('Failed to get application filter stats', [
                'company_id' => $companyId,
                'error' => $e->getMessage()
            ]);
            return [];
        }
    }

    /**
     * Get a specific application
     * GET /api/v1/applications/{id}
     */
    public function show($id): JsonResponse
    {
        try {
            $user = Auth::user();

            $application = JobApplication::whereHas('jobPost', function ($q) use ($user) {
                $q->where('company_id', $user->company_id);
            })
                ->with([
                    'candidate',
                    'jobPost',
                    'currentStage',
                    'interviews',
                    'reviews',
                    'comments',
                    'communications',
                    'stageHistory',
                    'filledDocuments'
                ])
                ->find($id);

            if (!$application) {
                return $this->notFoundResponse('Application not found');
            }

            return $this->successResponse(
                new JobApplicationResource($application),
                'Application retrieved successfully'
            );
        } catch (\Exception $e) {
            Log::error('Failed to get application', [
                'user_id' => Auth::id(),
                'application_id' => $id,
                'error' => $e->getMessage()
            ]);
            return $this->errorResponse('Failed to retrieve application', 500);
        }
    }

    /**
     * Apply for a job (candidate submits application)
     * POST /api/v1/jobs/{jobId}/apply
     */
    public function apply(ApplyJobRequest $request, $jobId): JsonResponse
    {
        try {
            $user = Auth::user();

            // if (!$user->hasRole('candidate')) {
            //     return $this->forbiddenResponse('Only candidates can apply for jobs');
            // }

            $job = JobPost::where('company_id', $user->company_id)
                ->where('status', 'published')
                ->find($jobId);

            if (!$job) {
                return $this->notFoundResponse('Job post not found or not available for application');
            }

            $result = $this->jobApplicationService->applyForJob(
                $request->validated(),
                $user->id,
                $jobId
            );

            return $this->createdResponse(
                new JobApplicationResource($result['application']),
                'Application submitted successfully'
            );
        } catch (\Exception $e) {
            Log::error('Failed to apply for job', [
                'user_id' => Auth::id(),
                'job_id' => $jobId,
                'error' => $e->getMessage()
            ]);
            return $this->errorResponse($e->getMessage(), 500);
        }
    }

    /**
     * Update an application (change status, add notes, etc.)
     * PUT /api/v1/applications/{id}
     */
    public function update(UpdateApplicationRequest $request, $id): JsonResponse
    {
        try {
            $user = Auth::user();

            $application = JobApplication::whereHas('jobPost', function ($q) use ($user) {
                $q->where('company_id', $user->company_id);
            })
                ->find($id);

            if (!$application) {
                return $this->notFoundResponse('Application not found');
            }

            DB::beginTransaction();

            $validated = $request->validated();
            $validated['updated_by'] = $user->id;

            // If status is being updated to rejected, set rejected_at
            if (isset($validated['status']) && $validated['status'] === 'rejected') {
                $validated['rejected_at'] = now();
            }

            // If status is being updated to withdrawn
            if (isset($validated['status']) && $validated['status'] === 'withdrawn') {
                $validated['rejection_reason'] = $validated['rejection_reason'] ?? 'Withdrawn by candidate';
            }

            $application->update($validated);

            DB::commit();

            return $this->successResponse(
                new JobApplicationResource($application->load(['candidate', 'jobPost', 'currentStage'])),
                'Application updated successfully'
            );
        } catch (ValidationException $e) {
            DB::rollBack();
            return $this->validationErrorResponse($e->errors());
        } catch (\Exception $e) {
            DB::rollBack();
            return $this->errorResponse('Failed to update application: ' . $e->getMessage(), 500);
        }
    }

    /**
     * Move application to next stage
     * POST /api/v1/applications/{id}/move-stage
     */
    public function moveStage(MoveApplicationStageRequest $request, $id): JsonResponse
    {
        try {
            $user = Auth::user();

            $result = $this->jobApplicationService->moveApplicationStage(
                $id,
                $request->validated(),
                $user->id
            );

            return $this->successResponse(
                new JobApplicationResource($result['application']),
                'Application moved to ' . $result['to_stage'] . ' stage'
            );
        } catch (\Exception $e) {
            Log::error('Failed to move application stage', [
                'user_id' => Auth::id(),
                'application_id' => $id,
                'error' => $e->getMessage()
            ]);
            return $this->errorResponse($e->getMessage(), 500);
        }
    }

    /**
     * Auto-move application to next stage with validation
     */
    public function moveToNextStage(int $applicationId, array $data, int $userId): array
    {
        DB::beginTransaction();

        try {
            $application = JobApplication::findOrFail($applicationId);

            // Get current stage
            $currentStageId = $application->current_stage_id;
            $currentStageName = $application->current_stage_name;

            if (!$currentStageId) {
                throw new \Exception('Application does not have a current stage');
            }

            // Get current stage details
            $currentStage = CompanyStage::find($currentStageId);
            if (!$currentStage) {
                throw new \Exception('Current stage not found');
            }

            // Check if current stage is final
            if ($this->isFinalStage($currentStage)) {
                throw new \Exception('Application is already at final stage: ' . $currentStageName);
            }

            // Get next stage
            $nextStage = $this->getNextStage($currentStage);
            if (!$nextStage) {
                throw new \Exception('No next stage available after: ' . $currentStageName);
            }

            // Validate stage transition is allowed
            if (!$this->validateStageTransition($currentStage, $nextStage, $application)) {
                throw new \Exception('Cannot move from ' . $currentStageName . ' to ' . $nextStage->name);
            }

            // Update application
            $application->update([
                'current_stage_id' => $nextStage->id,
                'current_stage_name' => $nextStage->name,
                'updated_by' => $userId,
                'modifiedon' => now(),
            ]);

            // Create stage history record
            $stageHistory = $this->createStageHistory($application, $currentStage, $nextStage, $data, $userId);

            // Handle stage-specific logic
            $this->handleStageTransition($application, $currentStage, $nextStage, $data, $userId);

            DB::commit();

            Log::info('Application moved to next stage', [
                'application_id' => $application->id,
                'from_stage' => $currentStageName,
                'to_stage' => $nextStage->name,
                'user_id' => $userId
            ]);

            return [
                'success' => true,
                'application' => $application->load(['candidate', 'jobPost', 'currentStage']),
                'from_stage' => $currentStageName,
                'to_stage' => $nextStage->name,
                'is_final_stage' => $this->isFinalStage($nextStage),
                'stage_history' => $stageHistory,
            ];
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Failed to move application to next stage', [
                'application_id' => $applicationId,
                'user_id' => $userId,
                'error' => $e->getMessage()
            ]);
            throw new \Exception('Failed to move to next stage: ' . $e->getMessage());
        }
    }

    /**
     * Reject an application
     * POST /api/v1/applications/{id}/reject
     */
    public function reject(Request $request, $id): JsonResponse
    {
        try {
            $user = Auth::user();

            // Find the application first
            $application = JobApplication::findOrFail($id);

            $validator = Validator::make($request->all(), [
                'rejection_reason' => 'required|string|max:1000',
                'notify_candidate' => 'boolean',
            ]);

            if ($validator->fails()) {
                return $this->validationErrorResponse($validator->errors()->toArray());
            }

            // Already rejected check
            if ($application->status === 'rejected') {
                return $this->errorResponse(
                    'This application is already rejected.',
                    400
                );
            }

            // Pass the already-found application to the service
            $result = $this->jobApplicationService->rejectApplication(
                $application,  // Pass the model instance, not just ID
                $request->all(),
                $user->id
            );

            return $this->successResponse(
                new JobApplicationResource($result['application']),
                'Application rejected successfully'
            );
        } catch (ModelNotFoundException $e) {
            return $this->errorResponse('Application not found.', 404);
        } catch (\Exception $e) {
            Log::error('Failed to reject application', [
                'user_id' => Auth::id(),
                'application_id' => $id,
                'error' => $e->getMessage()
            ]);
            return $this->errorResponse($e->getMessage(), 500);
        }
    }

    /**
     * Withdraw an application (candidate action)
     * POST /api/v1/applications/{id}/withdraw
     */
    // public function withdraw(Request $request, $id): JsonResponse
    // {
    //     try {
    //         $user = Auth::user();

    //         $application = JobApplication::where('candidate_id', $user->id)
    //             ->find($id);

    //         if (!$application) {
    //             return $this->notFoundResponse('Application not found');
    //         }

    //         DB::beginTransaction();

    //         $application->update([
    //             'status' => 'withdrawn',
    //             'rejection_reason' => $request->reason ?? 'Withdrawn by candidate',
    //             'updated_by' => $user->id,
    //         ]);

    //         DB::commit();

    //         Log::info('Application withdrawn by candidate', [
    //             'user_id' => $user->id,
    //             'application_id' => $id
    //         ]);

    //         return $this->successResponse(
    //             new JobApplicationResource($application->load(['jobPost'])),
    //             'Application withdrawn successfully'
    //         );
    //     } catch (\Exception $e) {
    //         DB::rollBack();
    //         Log::error('Failed to withdraw application', [
    //             'user_id' => Auth::id(),
    //             'application_id' => $id,
    //             'error' => $e->getMessage()
    //         ]);
    //         return $this->errorResponse('Failed to withdraw application: ' . $e->getMessage(), 500);
    //     }
    // }

    /**
     * Get application statistics
     * GET /api/v1/applications/statistics
     */
    public function statistics(Request $request): JsonResponse
    {
        try {
            $user = Auth::user();

            $result = $this->jobApplicationService->getStatistics(
                $user->company_id,
                $request->all()
            );

            return $this->successResponse(
                $result,
                'Application statistics retrieved successfully'
            );
        } catch (\Exception $e) {
            Log::error('Failed to get application statistics', [
                'user_id' => Auth::id(),
                'error' => $e->getMessage()
            ]);
            return $this->errorResponse('Failed to retrieve application statistics', 500);
        }
    }

    /**
     * Apply filters to applications query
     */
    private function applyApplicationFilters($query, Request $request): array
    {
        $filters = [];

        if ($request->has('status') && $request->status !== 'all') {
            $query->where('status', $request->status);
            $filters['status'] = $request->status;
        }

        if ($request->has('stage') && $request->stage !== 'all') {
            $query->where('current_stage_name', $request->stage);
            $filters['stage'] = $request->stage;
        }

        if ($request->has('job_id') && $request->job_id !== 'all') {
            $query->where('job_post_id', $request->job_id);
            $filters['job_id'] = $request->job_id;
        }

        if ($request->has('search')) {
            $search = $request->search;
            $query->whereHas('candidate', function ($q) use ($search) {
                $q->where('first_name', 'like', "%{$search}%")
                    ->orWhere('last_name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%")
                    ->orWhere('phone', 'like', "%{$search}%");
            });
            $filters['search'] = $search;
        }

        if ($request->has('date_from')) {
            $query->where('applied_at', '>=', $request->date_from);
            $filters['date_from'] = $request->date_from;
        }

        if ($request->has('date_to')) {
            $query->where('applied_at', '<=', $request->date_to);
            $filters['date_to'] = $request->date_to;
        }

        return $filters;
    }

    /**
     * Get application filter options for UI
     */
    private function getApplicationFilterOptions($jobId): array
    {
        return [
            'stages' => JobApplication::where('job_post_id', $jobId)
                ->whereNotNull('current_stage_name')
                ->distinct('current_stage_name')
                ->pluck('current_stage_name')
                ->toArray(),
            'status_counts' => JobApplication::where('job_post_id', $jobId)
                ->select('status', DB::raw('count(*) as count'))
                ->groupBy('status')
                ->pluck('count', 'status')
                ->toArray(),
        ];
    }

    /**
     * Get all applications filter options
     */
    private function getAllApplicationsFilterOptions($companyId): array
    {
        return [
            'stages' => JobApplication::whereHas('jobPost', function ($q) use ($companyId) {
                $q->where('company_id', $companyId);
            })
                ->whereNotNull('current_stage_name')
                ->distinct('current_stage_name')
                ->pluck('current_stage_name')
                ->toArray(),
            'status_options' => ['active', 'rejected', 'withdrawn', 'on_hold'],
            'jobs' => JobPost::where('company_id', $companyId)
                ->where('status', 'published')
                ->select('id', 'job_title', 'job_code')
                ->get()
                ->toArray(),
            'stage_counts' => JobApplication::whereHas('jobPost', function ($q) use ($companyId) {
                $q->where('company_id', $companyId);
            })
                ->where('status', 'active')
                ->select('current_stage_name', DB::raw('count(*) as count'))
                ->groupBy('current_stage_name')
                ->pluck('count', 'current_stage_name')
                ->toArray(),
        ];
    }

    /**
     * Get application statistics
     */
    private function getApplicationStatistics($companyId): array
    {
        return [
            'total' => JobApplication::whereHas('jobPost', function ($q) use ($companyId) {
                $q->where('company_id', $companyId);
            })->count(),
            'by_status' => JobApplication::whereHas('jobPost', function ($q) use ($companyId) {
                $q->where('company_id', $companyId);
            })
                ->select('status', DB::raw('count(*) as count'))
                ->groupBy('status')
                ->pluck('count', 'status')
                ->toArray(),
            'by_stage' => JobApplication::whereHas('jobPost', function ($q) use ($companyId) {
                $q->where('company_id', $companyId);
            })
                ->where('status', 'active')
                ->select('current_stage_name', DB::raw('count(*) as count'))
                ->groupBy('current_stage_name')
                ->pluck('count', 'current_stage_name')
                ->toArray(),
            'by_job' => JobApplication::whereHas('jobPost', function ($q) use ($companyId) {
                $q->where('company_id', $companyId);
            })
                ->join('job_posts', 'job_applications.job_post_id', '=', 'job_posts.id')
                ->select('job_posts.job_title', DB::raw('count(*) as count'))
                ->groupBy('job_posts.job_title')
                ->orderBy('count', 'desc')
                ->limit(10)
                ->pluck('count', 'job_title')
                ->toArray(),
        ];
    }

    /**
     * Get job application statistics
     */
    private function getJobApplicationStats($jobId, $companyId): array
    {
        $total = JobApplication::where('job_post_id', $jobId)->count();
        $active = JobApplication::where('job_post_id', $jobId)
            ->where('status', 'active')
            ->count();
        $hired = JobApplication::where('job_post_id', $jobId)
            ->where('current_stage_name', 'Hired')
            ->count();

        return [
            'total' => $total,
            'active' => $active,
            'hired' => $hired,
            'conversion_rate' => $total > 0 ? round(($hired / $total) * 100, 2) : 0,
            'by_stage' => JobApplication::where('job_post_id', $jobId)
                ->where('status', 'active')
                ->select('current_stage_name', DB::raw('count(*) as count'))
                ->groupBy('current_stage_name')
                ->pluck('count', 'current_stage_name')
                ->toArray(),
            'by_status' => JobApplication::where('job_post_id', $jobId)
                ->select('status', DB::raw('count(*) as count'))
                ->groupBy('status')
                ->pluck('count', 'status')
                ->toArray(),
        ];
    }
}
