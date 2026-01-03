<?php

namespace App\Models;

use App\Models\Relations\EmployeeJobDetailRelations;
use Illuminate\Database\Eloquent\Factories\HasFactory;


class EmployeeJobDetail extends BaseModel
{
    use HasFactory, EmployeeJobDetailRelations;

    protected $fillable = [
        'employee_id',
        'job_title',
        'department',
        'division',
        'employment_type',
        'workplace',
        'work_location',
        'start_date',
        'hire_date',
        'effective_date',
        'work_schedule',
    ];

    protected $casts = [
        'start_date' => 'date',
        'hire_date' => 'date',
        'effective_date' => 'date',
    ];
}