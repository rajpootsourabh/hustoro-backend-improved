<?php

namespace App\Models\Relations;

use App\Models\Employee;

trait EmployeeCompensationDetailRelations
{
    public function employee()
    {
        return $this->belongsTo(Employee::class);
    }
}