<?php

namespace App\Models\Relations;

use App\Models\CandidateApplication;
use App\Models\Employee;

trait CandidateApplicationCommentRelations
{
    public function candidateApplication()
    {
        return $this->belongsTo(CandidateApplication::class);
    }

    public function commentedBy()
    {
        return $this->belongsTo(Employee::class, 'commented_by');
    }
}