<?php

namespace App\Models\Scopes;

use Illuminate\Database\Eloquent\Builder;

trait JobPostScopes
{
    public function scopePublished(Builder $query)
    {
        return $query->where('status', 'published');
    }

    public function scopeDraft(Builder $query)
    {
        return $query->where('status', 'draft');
    }

    public function scopeActive(Builder $query)
    {
        return $query->whereIn('status', ['published', 'draft']);
    }
}