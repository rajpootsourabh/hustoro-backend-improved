<?php

namespace App\Services\Registration;

use App\Models\Company;
use App\Models\CompanyStage;
use App\Models\Document;
use App\Models\StageDocument;
use App\Data\StageDefaults;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class StageSetupService
{
    /**
     * Setup stages for a new company
     */
    public function setupCompanyStages(Company $company, string $stageType = 'default', ?array $customStages = null): array
    {
        Log::info('Setting up stages for company', [
            'company_id' => $company->id,
            'stage_type' => $stageType
        ]);

        // First, ensure default documents exist in system
        $this->ensureDefaultDocumentsExist();

        if ($stageType === 'custom' && !empty($customStages)) {
            return $this->createCustomStages($company, $customStages);
        } else {
            return $this->createDefaultStages($company);
        }
    }

    /**
     * Create default stages for a company (using your exact data)
     */
    private function createDefaultStages(Company $company): array
    {
        $createdStages = [];

        try {
            DB::beginTransaction();

            $defaultStages = StageDefaults::getDefaultHiringStages();
            
            foreach ($defaultStages as $stageData) {
                $stage = $this->createCompanyStage($company, $stageData);
                $createdStages[] = [
                    'id' => $stage->id,
                    'name' => $stage->name,
                    'type' => $stage->type,
                    'order' => $stage->stage_order
                ];
            }

            DB::commit();

            Log::info('Default stages created successfully', [
                'company_id' => $company->id,
                'stages' => $createdStages
            ]);

            return [
                'type' => 'default',
                'stage_count' => count($createdStages),
                'stages' => $createdStages
            ];

        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Failed to create default stages', [
                'company_id' => $company->id,
                'error' => $e->getMessage()
            ]);
            throw $e;
        }
    }

    /**
     * Create custom stages for a company
     */
    private function createCustomStages(Company $company, array $stagesData): array
    {
        $createdStages = [];

        try {
            DB::beginTransaction();

            foreach ($stagesData as $stageData) {
                // Validate and format custom stage data
                $formattedData = $this->formatCustomStageData($stageData);
                
                $stage = $this->createCompanyStage($company, $formattedData);
                $createdStages[] = [
                    'id' => $stage->id,
                    'name' => $stage->name,
                    'type' => $stage->type,
                    'order' => $stage->stage_order
                ];
            }

            DB::commit();

            Log::info('Custom stages created successfully', [
                'company_id' => $company->id,
                'stage_count' => count($createdStages)
            ]);

            return [
                'type' => 'custom',
                'stage_count' => count($createdStages),
                'stages' => $createdStages
            ];

        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Failed to create custom stages', [
                'company_id' => $company->id,
                'error' => $e->getMessage()
            ]);
            throw $e;
        }
    }

    /**
     * Create a single company stage with documents
     */
    private function createCompanyStage(Company $company, array $stageData): CompanyStage
    {
        // Create the stage
        $stage = CompanyStage::create([
            'company_id' => $company->id,
            'name' => $stageData['name'],
            'type' => $stageData['type'] ?? 'hiring',
            'stage_order' => $stageData['stage_order'] ?? 0,
            'is_active' => $stageData['is_active'] ?? true,
            'is_default' => $stageData['is_default'] ?? false,
            'description' => $stageData['description'] ?? null,
        ]);

        // Add documents if provided
        if (isset($stageData['documents']) && is_array($stageData['documents'])) {
            foreach ($stageData['documents'] as $documentData) {
                $this->attachDocumentToStage($stage, $documentData);
            }
        }

        return $stage;
    }

    /**
     * Attach a document to a stage
     */
    private function attachDocumentToStage(CompanyStage $stage, array $documentData): void
    {
        $document = Document::where('code', $documentData['document_code'])->first();
        
        if (!$document) {
            Log::warning("Document with code {$documentData['document_code']} not found for stage {$stage->name}");
            return;
        }

        StageDocument::create([
            'company_stage_id' => $stage->id,
            'document_id' => $document->id,
            'is_required' => $documentData['is_required'] ?? true,
            'document_order' => $documentData['document_order'] ?? 0,
        ]);
    }

    /**
     * Ensure default documents exist in the system
     */
    private function ensureDefaultDocumentsExist(): void
    {
        $defaultDocuments = StageDefaults::getDefaultDocuments();

        foreach ($defaultDocuments as $docData) {
            Document::firstOrCreate(
                ['code' => $docData['code']],
                [
                    'name' => $docData['name'],
                    'description' => $docData['description'],
                    'is_fillable' => $docData['is_fillable'],
                    'is_active' => $docData['is_active']
                ]
            );
        }
    }

    /**
     * Format custom stage data to match our structure
     */
    private function formatCustomStageData(array $stageData): array
    {
        $formatted = [
            'name' => $stageData['name'] ?? 'Unnamed Stage',
            'type' => in_array($stageData['type'] ?? '', ['hiring', 'onboarding', 'offboarding']) 
                ? $stageData['type'] 
                : 'hiring',
            'stage_order' => (int) ($stageData['order'] ?? $stageData['stage_order'] ?? 0),
            'is_active' => (bool) ($stageData['is_active'] ?? true),
            'is_default' => false, // Custom stages are never default
            'description' => $stageData['description'] ?? null,
        ];

        // Format documents if provided
        if (isset($stageData['documents']) && is_array($stageData['documents'])) {
            $formatted['documents'] = [];
            foreach ($stageData['documents'] as $doc) {
                $formatted['documents'][] = [
                    'document_code' => $doc['code'] ?? $doc['document_code'],
                    'is_required' => (bool) ($doc['isRequired'] ?? $doc['is_required'] ?? true),
                    'document_order' => (int) ($doc['order'] ?? $doc['document_order'] ?? 0),
                ];
            }
        }

        return $formatted;
    }

    /**
     * Get available documents for company setup
     */
    public function getAvailableDocuments(): array
    {
        return Document::where('is_active', true)
            ->orderBy('code')
            ->select(['id', 'code', 'name', 'description', 'is_fillable'])
            ->get()
            ->toArray();
    }
}