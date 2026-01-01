<?php

namespace App\Models;

use App\Models\Relations\SubscriptionPlanFeatureRelations;
use Illuminate\Database\Eloquent\Factories\HasFactory;


class SubscriptionPlanFeature extends BaseModel
{
    use HasFactory, SubscriptionPlanFeatureRelations;

    protected $fillable = [
        'subscription_plan_id',
        'feature_key',
        'feature_value',
        'description',
        'is_active',
        'metadata',
    ];

    protected $casts = [
        'feature_value' => 'array',
        'is_active' => 'boolean',
        'metadata' => 'array',
    ];

    // Scopes
    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }
}