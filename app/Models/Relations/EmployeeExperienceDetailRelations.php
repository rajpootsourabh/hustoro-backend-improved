<?php

namespace App\Models\Relations;

use App\Models\Employee;

trait EmployeeExperienceDetailRelations
{
    public function employee()
    {
        return $this->belongsTo(Employee::class);
    }
}