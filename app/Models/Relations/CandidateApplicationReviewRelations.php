<?php

namespace App\Models\Relations;

use App\Models\CandidateApplication;
use App\Models\Employee;

trait CandidateApplicationReviewRelations
{
    public function candidateApplication()
    {
        return $this->belongsTo(CandidateApplication::class);
    }

    public function reviewedBy()
    {
        return $this->belongsTo(Employee::class, 'reviewed_by');
    }
}
