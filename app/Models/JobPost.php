<?php

namespace App\Models;

use App\Models\Relations\JobPostRelations;
use App\Models\Scopes\JobPostScopes;
use Illuminate\Database\Eloquent\Factories\HasFactory;


class JobPost extends BaseModel
{
    use HasFactory, JobPostRelations, JobPostScopes;

    protected $fillable = [
        'company_id',
        'posted_by',
        'job_title',
        'job_code',
        'job_location',
        'job_workplace',
        'office_location',
        'description',
        'department',
        'employment_type',
        'experience_required',
        'education_required',
        'requirements',
        'benefits',
        'keywords',
        'min_salary',
        'max_salary',
        'currency',
        'status',
        'published_at',
    ];

    protected $casts = [
        'min_salary' => 'decimal:2',
        'max_salary' => 'decimal:2',
        'published_at' => 'datetime',
    ];
}