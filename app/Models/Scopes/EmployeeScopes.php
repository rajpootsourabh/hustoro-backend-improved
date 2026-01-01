<?php

namespace App\Models\Scopes;

use Illuminate\Database\Eloquent\Builder;

trait EmployeeScopes
{
    public function scopeActive(Builder $query)
    {
        return $query->where('status', 'active');
    }

    public function scopeInactive(Builder $query)
    {
        return $query->where('status', 'inactive');
    }

    public function scopeOnLeave(Builder $query)
    {
        return $query->where('status', 'on_leave');
    }
}