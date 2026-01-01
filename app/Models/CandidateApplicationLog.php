<?php

namespace App\Models;

use App\Models\Relations\CandidateApplicationLogRelations;
use Illuminate\Database\Eloquent\Factories\HasFactory;


class CandidateApplicationLog extends BaseModel
{
    use HasFactory, CandidateApplicationLogRelations;

    protected $fillable = [
        'candidate_application_id',
        'changed_by',
        'from_stage',
        'to_stage',
        'note',
        'changed_at',
    ];

    protected $casts = [
        'changed_at' => 'datetime',
    ];
}