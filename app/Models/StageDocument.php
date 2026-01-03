<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;

class StageDocument extends BaseModel
{
    use HasFactory;

    protected $fillable = [
        'company_stage_id', 'document_id', 'is_required',
        'document_order', 'document_config'
    ];

    protected $casts = [
        'is_required' => 'boolean',
        'document_config' => 'array'
    ];

    public function companyStage()
    {
        return $this->belongsTo(CompanyStage::class);
    }

    public function document()
    {
        return $this->belongsTo(Document::class);
    }
}