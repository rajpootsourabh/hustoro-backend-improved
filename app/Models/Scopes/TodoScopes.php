<?php

namespace App\Models\Scopes;

use Illuminate\Database\Eloquent\Builder;

trait TodoScopes
{
    public function scopeCompleted(Builder $query)
    {
        return $query->where('is_completed', true);
    }

    public function scopePending(Builder $query)
    {
        return $query->where('is_completed', false);
    }

    public function scopeOverdue(Builder $query)
    {
        return $query->where('due_date', '<', now())
                    ->where('is_completed', false);
    }
}