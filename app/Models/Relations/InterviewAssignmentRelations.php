<?php

namespace App\Models\Relations;

use App\Models\CandidateApplication;
use App\Models\Employee;

trait InterviewAssignmentRelations
{
    public function candidateApplication()
    {
        return $this->belongsTo(CandidateApplication::class);
    }

    public function assignedTo()
    {
        return $this->belongsTo(Employee::class, 'assigned_to');
    }

    public function assignedBy()
    {
        return $this->belongsTo(Employee::class, 'assigned_by');
    }
}