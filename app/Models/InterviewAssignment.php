<?php

namespace App\Models;

use App\Models\Relations\InterviewAssignmentRelations;
use Illuminate\Database\Eloquent\Factories\HasFactory;


class InterviewAssignment extends BaseModel
{
    use HasFactory, InterviewAssignmentRelations;

    protected $fillable = [
        'candidate_application_id',
        'assigned_to',
        'assigned_by',
        'interview_round',
        'scheduled_at',
        'status',
        'notes',
        'assigned_at',
    ];

    protected $casts = [
        'scheduled_at' => 'datetime',
        'assigned_at' => 'datetime',
    ];
}