<?php

namespace App\Models\Relations;

use App\Models\CandidateApplication;
use App\Models\Employee;

trait CandidateApplicationLogRelations
{
    public function candidateApplication()
    {
        return $this->belongsTo(CandidateApplication::class);
    }

    public function changedBy()
    {
        return $this->belongsTo(Employee::class, 'changed_by');
    }
}