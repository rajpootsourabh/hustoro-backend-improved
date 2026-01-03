<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;

class FilledDocument extends BaseModel
{
    use HasFactory;

    protected $table = 'filled_documents';

    protected $fillable = [
        'job_application_id', 'company_stage_id', 'document_id',
        'file_path', 'file_name', 'mime_type', 'file_size',
        'is_completed', 'completed_at', 'uploaded_by', 'verified_by',
        'verified_at'
    ];

    protected $casts = [
        'is_completed' => 'boolean',
        'completed_at' => 'datetime',
        'verified_at' => 'datetime'
    ];

    public function jobApplication()
    {
        return $this->belongsTo(JobApplication::class);
    }

    public function companyStage()
    {
        return $this->belongsTo(CompanyStage::class);
    }

    public function document()
    {
        return $this->belongsTo(Document::class);
    }

    public function uploadedBy()
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }

    public function verifiedBy()
    {
        return $this->belongsTo(User::class, 'verified_by');
    }
}