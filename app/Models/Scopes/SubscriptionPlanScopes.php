<?php

namespace App\Models\Scopes;

use Illuminate\Database\Eloquent\Builder;

trait SubscriptionPlanScopes
{
    public function scopeActive(Builder $query)
    {
        return $query->where('is_active', true);
    }

    public function scopeFeatured(Builder $query)
    {
        return $query->where('is_featured', true);
    }
}