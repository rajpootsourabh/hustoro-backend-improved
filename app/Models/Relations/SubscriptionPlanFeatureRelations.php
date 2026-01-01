<?php

namespace App\Models\Relations;

use App\Models\SubscriptionPlan;

trait SubscriptionPlanFeatureRelations
{
    public function subscriptionPlan()
    {
        return $this->belongsTo(SubscriptionPlan::class);
    }
}