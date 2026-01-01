<?php

namespace App\Models\Relations;

use App\Models\Employee;

trait EmployeeJobDetailRelations
{
    public function employee()
    {
        return $this->belongsTo(Employee::class);
    }

}