<?php

namespace App\Models;

use App\Models\Relations\SubscriptionPlanRelations;
use App\Models\Scopes\SubscriptionPlanScopes;
use Illuminate\Database\Eloquent\Factories\HasFactory;


class SubscriptionPlan extends BaseModel
{
    use HasFactory, SubscriptionPlanRelations, SubscriptionPlanScopes;

    protected $fillable = [
        'name',
        'description',
        'price',
        'duration_days',
        'employee_limit',
        'job_post_limit',
        'currency_code',
        'trial_days',
        'is_active',
        'version',
        'billing_cycle',
        'metadata',
        'is_featured',
    ];

    protected $casts = [
        'price' => 'decimal:2',
        'is_active' => 'boolean',
        'is_featured' => 'boolean',
        'metadata' => 'array',
    ];

    // Methods
    public function hasFeature($featureKey)
    {
        return $this->features()
                    ->where('feature_key', $featureKey)
                    ->where('is_active', true)
                    ->exists();
    }

    public function getFeatureValue($featureKey)
    {
        $feature = $this->features()
                       ->where('feature_key', $featureKey)
                       ->where('is_active', true)
                       ->first();

        return $feature ? $feature->feature_value : null;
    }
}