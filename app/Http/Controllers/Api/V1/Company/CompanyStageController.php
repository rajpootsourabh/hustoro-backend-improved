<?php

namespace App\Http\Controllers\Api\V1\Company;

use App\Http\Controllers\Api\V1\BaseController;
use App\Http\Requests\Api\V1\Company\CreateStageRequest;
use App\Http\Requests\Api\V1\Company\UpdateStageRequest;
use App\Http\Resources\Api\V1\Company\CompanyStageResource;
use App\Http\Resources\Api\V1\Company\StageDocumentResource;
use App\Models\Company;
use App\Models\CompanyStage;
use App\Models\Document;
use App\Services\Registration\StageSetupService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;

class CompanyStageController extends BaseController
{
    public function __construct(
        private StageSetupService $stageSetupService
    ) {}

    /**
     * Get available documents for company setup (public endpoint)
     * GET /api/v1/company-stages/available-documents
     */
    public function getAvailableDocuments(): JsonResponse
    {
        try {
            $documents = $this->stageSetupService->getAvailableDocuments();

            return $this->successResponse(
                $documents,
                'Available documents retrieved successfully'
            );
        } catch (\Exception $e) {
            Log::error('Failed to get available documents', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
            return $this->errorResponse('Failed to retrieve available documents', 500);
        }
    }

    /**
     * Get all stages for the authenticated user's company
     * GET /api/v1/company-stages
     */
    public function getCompanyStages(): JsonResponse
    {
        try {
            $user = Auth::user();

            if (!$user->company_id) {
                return $this->errorResponse('User does not belong to any company', 400);
            }

            $stages = CompanyStage::where('company_id', $user->company_id)
                ->where('is_active', true)
                ->orderBy('stage_order')
                ->with(['documents' => function ($query) {
                    $query->where('is_active', true)
                        ->orderBy('document_order');
                }])
                ->get();

            return $this->successResponse(
                CompanyStageResource::collection($stages),
                'Company stages retrieved successfully'
            );
        } catch (\Exception $e) {
            Log::error('Failed to get company stages', [
                'user_id' => Auth::id(),
                'error' => $e->getMessage()
            ]);
            return $this->errorResponse('Failed to retrieve company stages', 500);
        }
    }

    /**
     * Get a specific stage with its documents
     * GET /api/v1/company-stages/{id}
     */
    public function getStage($id): JsonResponse
    {
        try {
            $user = Auth::user();

            $stage = CompanyStage::where('company_id', $user->company_id)
                ->where('id', $id)
                ->with(['documents' => function ($query) {
                    $query->where('is_active', true)
                        ->orderBy('document_order');
                }])
                ->first();

            if (!$stage) {
                return $this->errorResponse('Stage not found or unauthorized', 404);
            }

            return $this->successResponse(
                new CompanyStageResource($stage),
                'Stage retrieved successfully'
            );
        } catch (\Exception $e) {
            Log::error('Failed to get stage', [
                'user_id' => Auth::id(),
                'stage_id' => $id,
                'error' => $e->getMessage()
            ]);
            return $this->errorResponse('Failed to retrieve stage', 500);
        }
    }

    /**
     * Create a new stage for the company
     * POST /api/v1/company-stages
     */
    public function createStage(CreateStageRequest $request): JsonResponse
    {
        try {
            $user = Auth::user();

            if (!$user->company_id) {
                return $this->errorResponse('User does not belong to any company', 400);
            }

            DB::beginTransaction();

            $validated = $request->validated();

            // Create the stage
            $stage = CompanyStage::create([
                'company_id' => $user->company_id,
                'name' => $validated['name'],
                'type' => $validated['type'] ?? 'hiring',
                'stage_order' => $validated['stage_order'] ?? 0,
                'description' => $validated['description'] ?? null,
                'is_active' => true,
                'is_default' => false,
            ]);

            // Attach documents if provided
            if (!empty($validated['documents'])) {
                foreach ($validated['documents'] as $documentData) {
                    $document = Document::where('code', $documentData['document_code'])
                        ->where('is_active', true)
                        ->first();

                    if ($document) {
                        $stage->documents()->attach($document->id, [
                            'is_required' => $documentData['is_required'] ?? true,
                            'document_order' => $documentData['document_order'] ?? 0,
                        ]);
                    }
                }
            }

            DB::commit();

            Log::info('Stage created successfully', [
                'user_id' => $user->id,
                'stage_id' => $stage->id,
                'company_id' => $user->company_id
            ]);

            return $this->createdResponse(
                new CompanyStageResource($stage->load('documents')),
                'Stage created successfully'
            );
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Failed to create stage', [
                'user_id' => Auth::id(),
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
            return $this->errorResponse('Failed to create stage: ' . $e->getMessage(), 500);
        }
    }

    /**
     * Update an existing stage
     * PUT /api/v1/company-stages/{id}
     */
    public function updateStage(UpdateStageRequest $request, $id): JsonResponse
    {
        try {
            $user = Auth::user();

            $stage = CompanyStage::where('company_id', $user->company_id)
                ->where('id', $id)
                ->first();

            if (!$stage) {
                return $this->errorResponse('Stage not found or unauthorized', 404);
            }

            // Prevent updating default stages
            if ($stage->is_default) {
                return $this->errorResponse('Cannot modify default stages', 400);
            }

            DB::beginTransaction();

            $validated = $request->validated();

            $stage->update([
                'name' => $validated['name'] ?? $stage->name,
                'type' => $validated['type'] ?? $stage->type,
                'stage_order' => $validated['stage_order'] ?? $stage->stage_order,
                'description' => $validated['description'] ?? $stage->description,
                'is_active' => $validated['is_active'] ?? $stage->is_active,
            ]);

            // Update documents if provided
            if (isset($validated['documents'])) {
                $stage->documents()->detach();

                foreach ($validated['documents'] as $documentData) {
                    $document = Document::where('code', $documentData['document_code'])
                        ->where('is_active', true)
                        ->first();

                    if ($document) {
                        $stage->documents()->attach($document->id, [
                            'is_required' => $documentData['is_required'] ?? true,
                            'document_order' => $documentData['document_order'] ?? 0,
                        ]);
                    }
                }
            }

            DB::commit();

            Log::info('Stage updated successfully', [
                'user_id' => $user->id,
                'stage_id' => $stage->id
            ]);

            return $this->successResponse(
                new CompanyStageResource($stage->load('documents')),
                'Stage updated successfully'
            );
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Failed to update stage', [
                'user_id' => Auth::id(),
                'stage_id' => $id,
                'error' => $e->getMessage()
            ]);
            return $this->errorResponse('Failed to update stage: ' . $e->getMessage(), 500);
        }
    }

    /**
     * Delete a stage (soft delete)
     * DELETE /api/v1/company-stages/{id}
     */
    public function deleteStage($id): JsonResponse
    {
        try {
            $user = Auth::user();

            $stage = CompanyStage::where('company_id', $user->company_id)
                ->where('id', $id)
                ->first();

            if (!$stage) {
                return $this->errorResponse('Stage not found or unauthorized', 404);
            }

            // Prevent deleting default stages
            if ($stage->is_default) {
                return $this->errorResponse('Cannot delete default stages', 400);
            }

            // Check if stage is being used in any job applications
            $usageCount = $stage->jobApplications()->count();
            if ($usageCount > 0) {
                return $this->errorResponse(
                    "Cannot delete stage. It is currently being used in $usageCount job applications.",
                    400
                );
            }

            $stage->delete();

            Log::info('Stage deleted successfully', [
                'user_id' => $user->id,
                'stage_id' => $id
            ]);

            return $this->successResponse(null, 'Stage deleted successfully');
        } catch (\Exception $e) {
            Log::error('Failed to delete stage', [
                'user_id' => Auth::id(),
                'stage_id' => $id,
                'error' => $e->getMessage()
            ]);
            return $this->errorResponse('Failed to delete stage: ' . $e->getMessage(), 500);
        }
    }

    /**
     * Get stage documents
     * GET /api/v1/company-stages/{id}/documents
     */
    public function getStageDocuments($id): JsonResponse
    {
        try {
            $user = Auth::user();

            $stage = CompanyStage::where('company_id', $user->company_id)
                ->where('id', $id)
                ->first();

            if (!$stage) {
                return $this->errorResponse('Stage not found or unauthorized', 404);
            }

            $documents = $stage->documents()
                ->where('is_active', true)
                ->orderBy('document_order')
                ->get();

            return $this->successResponse(
                StageDocumentResource::collection($documents),
                'Stage documents retrieved successfully'
            );
        } catch (\Exception $e) {
            Log::error('Failed to get stage documents', [
                'user_id' => Auth::id(),
                'stage_id' => $id,
                'error' => $e->getMessage()
            ]);
            return $this->errorResponse('Failed to retrieve stage documents', 500);
        }
    }

    /**
     * Reorder stages
     * POST /api/v1/company-stages/reorder
     */
    public function reorderStages(Request $request): JsonResponse
    {
        try {
            $user = Auth::user();

            $validator = Validator::make($request->all(), [
                'stages' => 'required|array',
                'stages.*.id' => 'required|exists:company_stages,id',
                'stages.*.stage_order' => 'required|integer|min:0'
            ]);

            if ($validator->fails()) {
                return $this->validationErrorResponse($validator->errors());
            }

            DB::beginTransaction();

            foreach ($request->stages as $stageData) {
                $stage = CompanyStage::where('company_id', $user->company_id)
                    ->where('id', $stageData['id'])
                    ->first();

                if ($stage) {
                    $stage->update(['stage_order' => $stageData['stage_order']]);
                }
            }

            DB::commit();

            Log::info('Stages reordered successfully', [
                'user_id' => $user->id,
                'company_id' => $user->company_id
            ]);

            return $this->successResponse(null, 'Stages reordered successfully');
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Failed to reorder stages', [
                'user_id' => Auth::id(),
                'error' => $e->getMessage()
            ]);
            return $this->errorResponse('Failed to reorder stages', 500);
        }
    }

    /**
     * Get stage types (for dropdowns)
     * GET /api/v1/company-stages/types
     */
    public function getStageTypes(): JsonResponse
    {
        try {
            $types = [
                ['value' => 'hiring', 'label' => 'Hiring Pipeline'],
                ['value' => 'onboarding', 'label' => 'Onboarding'],
                ['value' => 'offboarding', 'label' => 'Offboarding'],
            ];

            return $this->successResponse($types, 'Stage types retrieved successfully');
        } catch (\Exception $e) {
            Log::error('Failed to get stage types', ['error' => $e->getMessage()]);
            return $this->errorResponse('Failed to retrieve stage types', 500);
        }
    }
}
