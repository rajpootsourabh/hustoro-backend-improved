<?php

namespace App\Http\Resources\Api\V1\Company;

use Illuminate\Http\Resources\Json\JsonResource;

class CompanyStageResource extends JsonResource
{
    public function toArray($request)
    {
        return [
            'id' => $this->id,
            'company_id' => $this->company_id,
            'name' => $this->name,
            'type' => $this->type,
            'stage_order' => $this->stage_order,
            'description' => $this->description,
            'is_active' => (bool) $this->is_active,
            'is_default' => (bool) $this->is_default,

            // Only load when relation exists
            'documents' => StageDocumentResource::collection(
                $this->whenLoaded('documents')
            ),

            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
}
