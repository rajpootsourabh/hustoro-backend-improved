<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;

class ApplicationStageHistory extends BaseModel
{
    use HasFactory;

    protected $table = 'application_stage_history';

    protected $fillable = [
        'job_application_id', 'from_stage_id', 'to_stage_id',
        'from_stage_name', 'to_stage_name', 'changed_by',
        'notes', 'metadata', 'changed_at'
    ];

    protected $casts = [
        'changed_at' => 'datetime',
        'metadata' => 'array'
    ];

    public function jobApplication()
    {
        return $this->belongsTo(JobApplication::class);
    }

    public function fromStage()
    {
        return $this->belongsTo(CompanyStage::class, 'from_stage_id');
    }

    public function toStage()
    {
        return $this->belongsTo(CompanyStage::class, 'to_stage_id');
    }

    public function changedBy()
    {
        return $this->belongsTo(User::class, 'changed_by');
    }
}