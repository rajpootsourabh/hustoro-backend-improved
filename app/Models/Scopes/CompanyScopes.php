<?php

namespace App\Models\Scopes;

use Illuminate\Database\Eloquent\Builder;

trait CompanyScopes
{
    public function scopeActive(Builder $query)
    {
        return $query->where('is_active', true);
    }

    public function scopeApproved(Builder $query)
    {
        return $query->where('status', 'approved');
    }

    public function scopePending(Builder $query)
    {
        return $query->where('status', 'pending');
    }
}