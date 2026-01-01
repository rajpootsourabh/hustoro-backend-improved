<?php

namespace App\Models\Relations;

use App\Models\Employee;

trait EmployeeLegalDocumentRelations
{
    public function employee()
    {
        return $this->belongsTo(Employee::class);
    }

    public function verifiedBy()
    {
        return $this->belongsTo(Employee::class, 'verified_by');
    }
}