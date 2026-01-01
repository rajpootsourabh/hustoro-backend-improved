<?php

namespace App\Models;

use App\Models\Relations\CandidateApplicationRelations;
use Illuminate\Database\Eloquent\Factories\HasFactory;


class CandidateApplication extends BaseModel
{
    use HasFactory, CandidateApplicationRelations;

    protected $fillable = [
        'candidate_id',
        'job_post_id',
        'current_stage',
        'status',
        'applied_at',
    ];

    protected $casts = [
        'applied_at' => 'datetime',
    ];
}