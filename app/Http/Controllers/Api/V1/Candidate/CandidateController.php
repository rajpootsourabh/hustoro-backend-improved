<?php

namespace App\Http\Controllers\Api\V1\Candidate;

use App\Http\Controllers\Api\V1\BaseController;
use App\Http\Requests\Api\V1\Candidate\CreateCandidateRequest;
use App\Http\Requests\Api\V1\Candidate\UpdateCandidateRequest;
use App\Http\Requests\Api\V1\Candidate\AssignCandidateRequest;
use App\Http\Resources\Api\V1\Candidate\CandidateResource;
use App\Http\Resources\Api\V1\Candidate\CandidateCollection;
use App\Models\Candidate;
use App\Models\JobApplication;
use App\Services\Candidate\CandidateService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

class CandidateController extends BaseController
{
    private CandidateService $candidateService;

    public function __construct(CandidateService $candidateService)
    {
        $this->candidateService = $candidateService;
    }

    /**
     * Get all candidates with filtering and pagination
     * GET /api/v1/candidates
     */
    public function index(Request $request): JsonResponse
    {
        try {
            $user = Auth::user();
            
            $query = Candidate::where('company_id', $user->company_id)
                ->with(['jobApplications.jobPost', 'jobApplications.currentStage'])
                ->orderBy('createdon', 'desc');

            // Apply filters
            $this->applyCandidateFilters($query, $request);

            // Pagination
            $perPage = $request->get('per_page', 15);
            $candidates = $query->paginate($perPage);

            // Get statistics
            $stats = $this->candidateService->getCandidateStats($user->company_id);

            return $this->successResponse(
                new CandidateCollection($candidates),
                'Candidates retrieved successfully',
                200,
                [
                    'statistics' => $stats,
                ]
            );

        } catch (\Exception $e) {
            Log::error('Failed to get candidates', [
                'user_id' => Auth::id(),
                'error' => $e->getMessage()
            ]);
            return $this->errorResponse('Failed to retrieve candidates', 500);
        }
    }

    /**
     * Get a specific candidate with details
     * GET /api/v1/candidates/{id}
     */
    public function show($id): JsonResponse
    {
        try {
            $user = Auth::user();
            
            $candidate = Candidate::where('company_id', $user->company_id)
                ->with([
                    'jobApplications.jobPost',
                    'jobApplications.currentStage',
                    'jobApplications.interviews',
                    'jobApplications.reviews'
                ])
                ->find($id);

            if (!$candidate) {
                return $this->notFoundResponse('Candidate not found');
            }

            return $this->successResponse(
                new CandidateResource($candidate),
                'Candidate retrieved successfully'
            );

        } catch (\Exception $e) {
            Log::error('Failed to get candidate', [
                'user_id' => Auth::id(),
                'candidate_id' => $id,
                'error' => $e->getMessage()
            ]);
            return $this->errorResponse('Failed to retrieve candidate', 500);
        }
    }

    /**
     * Update a candidate
     * PUT /api/v1/candidates/{id}
     */
    public function update(UpdateCandidateRequest $request, $id): JsonResponse
    {
        try {
            $user = Auth::user();
            
            $result = $this->candidateService->updateCandidate(
                $id,
                $request->validated(),
                $user->company_id,
                $user->id
            );

            Log::info('Candidate updated successfully', [
                'user_id' => $user->id,
                'candidate_id' => $result['candidate']->id
            ]);

            return $this->successResponse(
                new CandidateResource($result['candidate']),
                'Candidate updated successfully'
            );

        } catch (\Exception $e) {
            Log::error('Failed to update candidate', [
                'user_id' => Auth::id(),
                'candidate_id' => $id,
                'error' => $e->getMessage()
            ]);
            return $this->errorResponse($e->getMessage(), 500);
        }
    }

    /**
     * Assign candidate to an employee
     * POST /api/v1/candidates/{id}/assign/{employeeId}
     */
    public function assign(AssignCandidateRequest $request, $id, $employeeId): JsonResponse
    {
        try {
            $user = Auth::user();
            
            $result = $this->candidateService->assignCandidate(
                $id,
                $employeeId,
                $request->validated(),
                $user->company_id,
                $user->id
            );

            Log::info('Candidate assigned successfully', [
                'user_id' => $user->id,
                'candidate_id' => $id,
                'employee_id' => $employeeId
            ]);

            return $this->successResponse(
                new CandidateResource($result['candidate']),
                'Candidate assigned successfully'
            );

        } catch (\Exception $e) {
            Log::error('Failed to assign candidate', [
                'user_id' => Auth::id(),
                'candidate_id' => $id,
                'employee_id' => $employeeId,
                'error' => $e->getMessage()
            ]);
            return $this->errorResponse($e->getMessage(), 500);
        }
    }

    /**
     * Search candidates
     * GET /api/v1/candidates/search
     */
    public function search(Request $request): JsonResponse
    {
        try {
            $user = Auth::user();
            
            $validator = Validator::make($request->all(), [
                'query' => 'required|string|min:2',
                'status' => 'nullable|in:new,contacted,shortlisted,interview,offer,hired,rejected,on_hold',
            ]);

            if ($validator->fails()) {
                return $this->validationErrorResponse($validator->errors());
            }

            $search = $request->query;
            $query = Candidate::where('company_id', $user->company_id)
                ->where(function ($q) use ($search) {
                    $q->where('first_name', 'like', "%{$search}%")
                      ->orWhere('last_name', 'like', "%{$search}%")
                      ->orWhere('email', 'like', "%{$search}%")
                      ->orWhere('phone', 'like', "%{$search}%")
                      ->orWhere('current_designation', 'like', "%{$search}%");
                });

            if ($request->has('status')) {
                $query->where('status', $request->status);
            }

            $candidates = $query->orderBy('createdon', 'desc')
                ->paginate($request->get('per_page', 15));

            return $this->successResponse(
                new CandidateCollection($candidates),
                'Search results retrieved successfully'
            );

        } catch (\Exception $e) {
            Log::error('Failed to search candidates', [
                'user_id' => Auth::id(),
                'error' => $e->getMessage()
            ]);
            return $this->errorResponse($e->getMessage(), 500);
        }
    }

    /**
     * Get my assigned candidates (for employees/managers)
     * GET /api/v1/candidates/assigned/mine
     */
    public function myAssignedCandidates(Request $request): JsonResponse
    {
        try {
            $user = Auth::user();
            
            $candidates = Candidate::where('company_id', $user->company_id)
                ->where('assigned_to', $user->employee->id)
                ->with(['jobApplications.jobPost'])
                ->orderBy('createdon', 'desc')
                ->paginate($request->get('per_page', 15));

            return $this->successResponse(
                new CandidateCollection($candidates),
                'Assigned candidates retrieved successfully'
            );

        } catch (\Exception $e) {
            Log::error('Failed to get assigned candidates', [
                'user_id' => Auth::id(),
                'error' => $e->getMessage()
            ]);
            return $this->errorResponse($e->getMessage(), 500);
        }
    }

    /**
     * Delete a candidate
     * DELETE /api/v1/candidates/{id}
     */
    public function destroy($id): JsonResponse
    {
        try {
            $user = Auth::user();
            
            $candidate = Candidate::where('company_id', $user->company_id)
                ->find($id);

            if (!$candidate) {
                return $this->notFoundResponse('Candidate not found');
            }

            // Check if candidate has applications
            if ($candidate->jobApplications()->count() > 0) {
                return $this->errorResponse('Cannot delete candidate with existing job applications', 400);
            }

            $candidate->delete();

            Log::info('Candidate deleted successfully', [
                'user_id' => $user->id,
                'candidate_id' => $id
            ]);

            return $this->successResponse(
                null,
                'Candidate deleted successfully'
            );

        } catch (\Exception $e) {
            Log::error('Failed to delete candidate', [
                'user_id' => Auth::id(),
                'candidate_id' => $id,
                'error' => $e->getMessage()
            ]);
            return $this->errorResponse('Failed to delete candidate', 500);
        }
    }

    /**
     * Apply filters to candidate query
     */
    private function applyCandidateFilters($query, Request $request): void
    {
        if ($request->has('status') && $request->status !== 'all') {
            $query->where('status', $request->status);
        }

        if ($request->has('assigned_to') && $request->assigned_to !== 'all') {
            if ($request->assigned_to === 'unassigned') {
                $query->whereNull('assigned_to');
            } else {
                $query->where('assigned_to', $request->assigned_to);
            }
        }

        if ($request->has('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('first_name', 'like', "%{$search}%")
                  ->orWhere('last_name', 'like', "%{$search}%")
                  ->orWhere('email', 'like', "%{$search}%")
                  ->orWhere('phone', 'like', "%{$search}%")
                  ->orWhere('current_designation', 'like', "%{$search}%");
            });
        }

        if ($request->has('date_from')) {
            $query->where('createdon', '>=', $request->date_from);
        }

        if ($request->has('date_to')) {
            $query->where('createdon', '<=', $request->date_to);
        }

        if ($request->has('experience_min')) {
            $query->where('total_experience', '>=', $request->experience_min);
        }

        if ($request->has('experience_max')) {
            $query->where('total_experience', '<=', $request->experience_max);
        }
    }
}