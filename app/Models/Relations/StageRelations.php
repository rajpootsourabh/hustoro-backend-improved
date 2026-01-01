<?php

namespace App\Models\Relations;

use App\Models\CandidateApplication;

trait StageRelations
{
    public function candidateApplications()
    {
        return $this->hasMany(CandidateApplication::class, 'current_stage', 'slug');
    }
}