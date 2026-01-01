<?php

namespace App\Models;

use App\Models\Relations\EmployeeExperienceDetailRelations;
use Illuminate\Database\Eloquent\Factories\HasFactory;


class EmployeeExperienceDetail extends BaseModel
{
    use HasFactory, EmployeeExperienceDetailRelations;

    protected $fillable = [
        'employee_id',
        'education',
        'work_experience',
        'skills',
        'languages',
        'certifications',
        'resume',
    ];

    protected $casts = [
        'education' => 'array',
        'work_experience' => 'array',
        'skills' => 'array',
        'languages' => 'array',
        'certifications' => 'array',
    ];
}