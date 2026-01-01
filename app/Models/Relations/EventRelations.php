<?php

namespace App\Models\Relations;

use App\Models\Company;
use App\Models\Employee;

trait EventRelations
{
    public function company()
    {
        return $this->belongsTo(Company::class);
    }

    public function createdBy()
    {
        return $this->belongsTo(Employee::class, 'created_by');
    }
}