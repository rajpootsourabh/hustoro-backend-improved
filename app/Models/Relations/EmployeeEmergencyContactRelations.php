<?php

namespace App\Models\Relations;

use App\Models\Employee;

trait EmployeeEmergencyContactRelations
{
    public function employee()
    {
        return $this->belongsTo(Employee::class);
    }
}