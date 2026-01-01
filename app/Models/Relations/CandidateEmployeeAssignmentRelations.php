<?php

namespace App\Models\Relations;

use App\Models\Candidate;
use App\Models\Employee;

trait CandidateEmployeeAssignmentRelations
{
    public function employee()
    {
        return $this->belongsTo(Employee::class);
    }

    public function candidate()
    {
        return $this->belongsTo(Candidate::class);
    }

    public function assignedBy()
    {
        return $this->belongsTo(Employee::class, 'assigned_by');
    }
}