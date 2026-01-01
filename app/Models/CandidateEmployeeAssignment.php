<?php

namespace App\Models;

use App\Models\Relations\CandidateEmployeeAssignmentRelations;
use Illuminate\Database\Eloquent\Factories\HasFactory;


class CandidateEmployeeAssignment extends BaseModel
{
    use HasFactory, CandidateEmployeeAssignmentRelations;

    protected $fillable = [
        'employee_id',
        'candidate_id',
        'assigned_by',
        'notes',
        'assigned_at',
    ];

    protected $casts = [
        'assigned_at' => 'datetime',
    ];
}