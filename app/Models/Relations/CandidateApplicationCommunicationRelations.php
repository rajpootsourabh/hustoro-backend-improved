<?php

namespace App\Models\Relations;

use App\Models\CandidateApplication;
use App\Models\Employee;

trait CandidateApplicationCommunicationRelations
{
    public function candidateApplication()
    {
        return $this->belongsTo(CandidateApplication::class);
    }

    public function sentBy()
    {
        return $this->belongsTo(Employee::class, 'sent_by');
    }
}