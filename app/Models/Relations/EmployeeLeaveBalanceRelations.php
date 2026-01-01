<?php

namespace App\Models\Relations;

use App\Models\Employee;
use App\Models\TimeOffType;

trait EmployeeLeaveBalanceRelations
{
    public function employee()
    {
        return $this->belongsTo(Employee::class);
    }

    public function timeOffType()
    {
        return $this->belongsTo(TimeOffType::class);
    }
}