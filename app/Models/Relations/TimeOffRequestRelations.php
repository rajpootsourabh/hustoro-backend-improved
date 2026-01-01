<?php

namespace App\Models\Relations;

use App\Models\Employee;
use App\Models\TimeOffType;

trait TimeOffRequestRelations
{
    public function employee()
    {
        return $this->belongsTo(Employee::class);
    }

    public function manager()
    {
        return $this->belongsTo(Employee::class, 'manager_id');
    }

    public function timeOffType()
    {
        return $this->belongsTo(TimeOffType::class);
    }

    public function updatedBy()
    {
        return $this->belongsTo(Employee::class, 'updated_by');
    }
}