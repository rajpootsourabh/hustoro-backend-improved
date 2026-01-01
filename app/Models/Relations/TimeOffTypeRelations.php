<?php

namespace App\Models\Relations;

use App\Models\EmployeeLeaveBalance;
use App\Models\TimeOffRequest;

trait TimeOffTypeRelations
{
    public function leaveBalances()
    {
        return $this->hasMany(EmployeeLeaveBalance::class);
    }

    public function timeOffRequests()
    {
        return $this->hasMany(TimeOffRequest::class);
    }
}