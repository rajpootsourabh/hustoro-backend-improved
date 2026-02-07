<?php

namespace App\Http\Controllers\Api\V1\JobPost;

use App\Http\Controllers\Api\V1\BaseController;
use App\Http\Requests\Api\V1\JobPost\CreateJobPostRequest;
use App\Http\Requests\Api\V1\JobPost\UpdateJobPostRequest;
use App\Http\Requests\Api\V1\JobPost\PublishJobRequest;
use App\Http\Resources\Api\V1\JobPost\JobPostResource;
use App\Http\Resources\Api\V1\JobPost\JobPostCollection;
use App\Models\CompanyStage;
use App\Models\JobPost;
use App\Services\JobPost\JobPostService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

class JobPostController extends BaseController
{
    private JobPostService $jobPostService;

    public function __construct(JobPostService $jobPostService)
    {
        $this->jobPostService = $jobPostService;
    }

    // Create a job post
    public function createJobPost(CreateJobPostRequest $request): JsonResponse
    {
        try {
            $user = Auth::user();

            $result = $this->jobPostService->createJobPost(
                $request->validated(),
                $user->company_id,
                $user->id
            );

            return $this->createdResponse(
                new JobPostResource($result['job']),
                'Job post created successfully'
            );
        } catch (\Exception $e) {
            Log::error('Failed to create job post', [
                'user_id' => Auth::id(),
                'error' => $e->getMessage()
            ]);
            return $this->errorResponse($e->getMessage(), 500);
        }
    }

    public function update(UpdateJobPostRequest $request, $id): JsonResponse
    {
        try {
            $user = Auth::user();

            $forceUpdate = $request->has('force_update');

            $result = $this->jobPostService->updateJobPost(
                $id,
                $request->validated(),
                $user->company_id,
                $user->id,
                $forceUpdate
            );

            return $this->successResponse(
                new JobPostResource($result['job']),
                'Job post updated successfully'
            );
        } catch (\Exception $e) {
            Log::error('Failed to update job post', [
                'user_id' => Auth::id(),
                'job_id' => $id,
                'error' => $e->getMessage()
            ]);
            return $this->errorResponse($e->getMessage(), 500);
        }
    }

    /**
     * Delete a job post
     * DELETE /api/v1/jobs/{id}
     */
    public function destroy($id): JsonResponse
    {
        try {
            $user = Auth::user();

            $job = JobPost::where('company_id', $user->company_id)
                ->where('id', $id)
                ->first();

            if (!$job) {
                return $this->notFoundResponse('Job post not found');
            }

            // Check if user has permission to delete
            // // Company owners and managers can delete, employees cannot
            // if (!$user->hasAnyRole(['company_owner', 'manager'])) {
            //     return $this->forbiddenResponse('You do not have permission to delete job posts');
            // }

            // Use service to handle deletion logic
            $result = $this->jobPostService->deleteJobPost(
                $id,
                $user->company_id,
                $user->id
            );

            if (!$result['success']) {
                return $this->errorResponse($result['message'], 400);
            }

            Log::info('Job post deleted successfully', [
                'user_id' => $user->id,
                'job_id' => $id
            ]);

            return $this->successResponse(null, $result['message']);
        } catch (\Exception $e) {
            Log::error('Failed to delete job post', [
                'user_id' => Auth::id(),
                'job_id' => $id,
                'error' => $e->getMessage()
            ]);
            return $this->errorResponse('Failed to delete job post: ' . $e->getMessage(), 500);
        }
    }

    public function publish(PublishJobRequest $request, $id): JsonResponse
    {
        try {
            $user = Auth::user();

            $result = $this->jobPostService->publishJobPost(
                $id,
                $user->company_id,
                $user->id
            );

            return $this->successResponse(
                new JobPostResource($result['job']),
                'Job post published successfully'
            );
        } catch (\Exception $e) {
            Log::error('Failed to publish job post', [
                'user_id' => Auth::id(),
                'job_id' => $id,
                'error' => $e->getMessage()
            ]);
            return $this->errorResponse($e->getMessage(), 500);
        }
    }

    public function duplicate($id): JsonResponse
    {
        try {
            $user = Auth::user();

            $result = $this->jobPostService->duplicateJobPost(
                $id,
                $user->company_id,
                $user->id
            );

            return $this->createdResponse(
                new JobPostResource($result['job']),
                'Job post duplicated successfully'
            );
        } catch (\Exception $e) {
            Log::error('Failed to duplicate job post', [
                'user_id' => Auth::id(),
                'job_id' => $id,
                'error' => $e->getMessage()
            ]);
            return $this->errorResponse($e->getMessage(), 500);
        }
    }

    public function search(Request $request): JsonResponse
    {
        try {
            $user = Auth::user();

            $validator = Validator::make($request->all(), [
                'query' => 'required|string|min:2',
                'location' => 'nullable|string',
                'type' => 'nullable|in:onsite,hybrid,remote',
                'department' => 'nullable|string',
                'status' => 'nullable|in:draft,published,closed,archived',
            ]);

            if ($validator->fails()) {
                return $this->validationErrorResponse($validator->errors()->toArray());
            }

            // Get paginated results
            $jobs = $this->jobPostService->searchJobPosts(
                $request->all(),
                $user->company_id
            );

            // Build filters applied
            $filtersApplied = $request->only(['location', 'type', 'department', 'status']);

            return $this->successResponse(
                new JobPostCollection($jobs),
                'Search results retrieved successfully',
                200,
                [
                    'search_query' => $request->query,
                    'filters_applied' => array_filter($filtersApplied) // Remove null values
                ]
            );
        } catch (\Exception $e) {
            Log::error('Failed to search job posts', [
                'user_id' => Auth::id(),
                'error' => $e->getMessage()
            ]);
            return $this->errorResponse($e->getMessage(), 500);
        }
    }

    public function index(Request $request): JsonResponse
    {
        try {
            $user = Auth::user();

            $query = JobPost::where('company_id', $user->company_id)
                ->with(['postedBy'])
                ->orderBy('createdon', 'desc');

            $filters = $this->applyFilters($query, $request);
            $filterCounts = $this->jobPostService->getJobPostStats($user->company_id);

            $perPage = $request->get('per_page', 15);
            $jobs = $query->paginate($perPage);

            // Create the collection
            $collection = new JobPostCollection($jobs);

            // Return with custom meta data using the 4th parameter
            return $this->successResponse(
                $collection,
                'Job posts retrieved successfully',
                200,
                [
                    'filter_counts' => $filterCounts,
                    'filters_applied' => $filters,
                ]
            );
        } catch (\Exception $e) {
            Log::error('Failed to get job posts', [
                'user_id' => Auth::id(),
                'error' => $e->getMessage()
            ]);
            return $this->errorResponse('Failed to retrieve job posts', 500);
        }
    }

    /**
     * Display a single job post
     * GET /api/v1/jobs/{id}
     */
    public function show($id): JsonResponse
    {
        try {
            $user = Auth::user();

            // Find the job post with eager loading
            $job = JobPost::where('company_id', $user->company_id)
                ->with(['postedBy'])  // Same eager loading as index
                ->find($id);

            if (!$job) {
                return $this->notFoundResponse('Job post not found');
            }

            // Return with custom meta data using the 4th parameter
            return $this->successResponse(
                new JobPostResource($job),
                'Job post retrieved successfully',
                200,
                [
                    'single_job' => true,
                ]
            );
        } catch (\Exception $e) {
            Log::error('Failed to retrieve job post', [
                'user_id' => Auth::id(),
                'job_id' => $id,
                'error' => $e->getMessage()
            ]);
            return $this->errorResponse('Failed to retrieve job post', 500);
        }
    }

    public function getJobsWithStats(Request $request): JsonResponse
    {
        try {
            $user = Auth::user();
            $companyId = $user->company_id;

            $result = $this->jobPostService->getJobsWithStats($companyId);

            return $this->successResponse(
                $result,
                'Jobs with stats retrieved successfully'
            );
        } catch (\Exception $e) {
            Log::error('Failed to get jobs with stats', [
                'user_id' => Auth::id(),
                'error' => $e->getMessage()
            ]);
            return $this->errorResponse($e->getMessage(), 500);
        }
    }


    /**
     * Apply filters to query
     */
    private function applyFilters($query, Request $request): array
    {
        $filters = [];

        if ($request->has('status') && $request->status !== 'all') {
            $query->where('status', $request->status);
            $filters['status'] = $request->status;
        }

        if ($request->has('department') && $request->department !== 'all') {
            $query->where('department', $request->department);
            $filters['department'] = $request->department;
        }

        if ($request->has('employment_type') && $request->employment_type !== 'all') {
            $query->where('employment_type', $request->employment_type);
            $filters['employment_type'] = $request->employment_type;
        }

        if ($request->has('job_workplace') && $request->job_workplace !== 'all') {
            $query->where('job_workplace', $request->job_workplace);
            $filters['job_workplace'] = $request->job_workplace;
        }

        if ($request->has('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('job_title', 'like', "%{$search}%")
                    ->orWhere('job_code', 'like', "%{$search}%")
                    ->orWhere('job_location', 'like', "%{$search}%")
                    ->orWhere('description', 'like', "%{$search}%")
                    ->orWhere('keywords', 'like', "%{$search}%");
            });
            $filters['search'] = $search;
        }

        return $filters;
    }
}
