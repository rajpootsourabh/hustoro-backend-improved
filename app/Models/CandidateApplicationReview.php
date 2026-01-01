<?php

namespace App\Models;

use App\Models\Relations\CandidateApplicationReviewRelations;
use Illuminate\Database\Eloquent\Factories\HasFactory;


class CandidateApplicationReview extends BaseModel
{
    use HasFactory, CandidateApplicationReviewRelations;

    protected $fillable = [
        'candidate_application_id',
        'reviewed_by',
        'rating',
        'feedback',
        'evaluation_criteria',
    ];

    protected $casts = [
        'evaluation_criteria' => 'array',
    ];
}