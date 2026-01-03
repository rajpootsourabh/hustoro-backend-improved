<?php

namespace App\Http\Resources\Api\V1\Company;

use Illuminate\Http\Resources\Json\JsonResource;

class StageDocumentResource extends JsonResource
{
    public function toArray($request)
    {
        return [
            'id' => $this->id,
            'document_id' => $this->id,
            'code' => $this->code,
            'name' => $this->name,
            'description' => $this->description,
            'is_fillable' => (bool) $this->is_fillable,
            'is_required' => (bool) $this->pivot->is_required,
            'document_order' => $this->pivot->document_order,
            'stage_id' => $this->pivot->company_stage_id,
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
}