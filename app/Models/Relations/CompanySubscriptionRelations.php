<?php

namespace App\Models\Relations;

use App\Models\Company;
use App\Models\SubscriptionPlan;

trait CompanySubscriptionRelations
{
    public function company()
    {
        return $this->belongsTo(Company::class);
    }

    public function subscriptionPlan()
    {
        return $this->belongsTo(SubscriptionPlan::class);
    }
}