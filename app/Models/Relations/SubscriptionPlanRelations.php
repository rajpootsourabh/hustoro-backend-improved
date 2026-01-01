<?php

namespace App\Models\Relations;

use App\Models\CompanySubscription;
use App\Models\SubscriptionPlanFeature;

trait SubscriptionPlanRelations
{
    public function features()
    {
        return $this->hasMany(SubscriptionPlanFeature::class);
    }

    public function companySubscriptions()
    {
        return $this->hasMany(CompanySubscription::class);
    }
}