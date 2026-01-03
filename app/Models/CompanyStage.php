<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class CompanyStage extends BaseModel
{
    use HasFactory;

    protected $fillable = [
        'company_id',
        'name',
        'type',
        'stage_order',
        'is_active',
        'description'
    ];

    protected $casts = [
        'is_active' => 'boolean'
    ];

    public function company()
    {
        return $this->belongsTo(Company::class);
    }

    /**
     * Documents associated with this stage
     */
    public function documents(): BelongsToMany
    {
        return $this->belongsToMany(
            Document::class,
            'stage_documents',
            'company_stage_id',
            'document_id'
        )->withPivot([
            'is_required',
            'document_order',
        ])->orderBy('pivot_document_order');
    }

    
    public function filledDocuments()
    {
        return $this->hasMany(FilledDocument::class);
    }

    public function jobApplications()
    {
        return $this->hasMany(JobApplication::class, 'current_stage_id');
    }

    public function interviews()
    {
        return $this->hasMany(Interview::class, 'stage_id');
    }
}
