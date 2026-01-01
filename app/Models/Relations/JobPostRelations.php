<?php

namespace App\Models\Relations;

use App\Models\CandidateApplication;
use App\Models\Company;
use App\Models\Employee;

trait JobPostRelations
{
    public function company()
    {
        return $this->belongsTo(Company::class);
    }

    public function postedBy()
    {
        return $this->belongsTo(Employee::class, 'posted_by');
    }

    public function applications()
    {
        return $this->hasMany(CandidateApplication::class);
    }
}