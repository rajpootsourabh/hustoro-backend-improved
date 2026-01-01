<?php

namespace App\Models\Relations;

use App\Models\Candidate;

trait SourceRelations
{
    public function candidates()
    {
        return $this->hasMany(Candidate::class);
    }
}