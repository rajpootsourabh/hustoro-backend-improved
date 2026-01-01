<?php

namespace App\Models;

use App\Models\Relations\CandidateApplicationCommentRelations;
use Illuminate\Database\Eloquent\Factories\HasFactory;


class CandidateApplicationComment extends BaseModel
{
    use HasFactory, CandidateApplicationCommentRelations;

    protected $fillable = [
        'candidate_application_id',
        'commented_by',
        'comment',
        'is_internal',
    ];

    protected $casts = [
        'is_internal' => 'boolean',
    ];
}