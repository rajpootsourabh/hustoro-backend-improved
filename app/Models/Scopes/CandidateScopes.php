<?php

namespace App\Models\Scopes;

use Illuminate\Database\Eloquent\Builder;

trait CandidateScopes
{
    public function scopeNew(Builder $query)
    {
        return $query->where('status', 'new');
    }

    public function scopeHired(Builder $query)
    {
        return $query->where('status', 'hired');
    }

    public function scopeActive(Builder $query)
    {
        return $query->whereIn('status', ['new', 'contacted', 'interview', 'offer']);
    }
}