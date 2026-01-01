<?php

namespace App\Models\Relations;

use App\Models\Employee;

trait EmployeePersonalDetailRelations
{
    public function employee()
    {
        return $this->belongsTo(Employee::class);
    }
}