<?php

namespace App\Services\Subscription;

use App\Models\Company;
use App\Models\CompanySubscription;
use App\Models\SubscriptionPlan;
use Illuminate\Support\Facades\Log;

class SubscriptionService
{
    public function assignDefaultSubscription(Company $company): void
    {
        try {
            $trialPlan = $this->getTrialPlan();

            if ($trialPlan) {
                $this->createCompanySubscription($company, $trialPlan);
                Log::info('Default subscription assigned', [
                    'company_id' => $company->id,
                    'plan_id' => $trialPlan->id
                ]);
            } else {
                Log::warning('No trial subscription plan found');
            }
        } catch (\Exception $e) {
            Log::error('Failed to assign default subscription', [
                'company_id' => $company->id,
                'error' => $e->getMessage()
            ]);
            // Don't throw - subscription failure shouldn't block registration
        }
    }

    private function getTrialPlan(): ?SubscriptionPlan
    {
        return SubscriptionPlan::where('is_active', true)
            ->where('trial_days', '>', 0)
            ->orderBy('trial_days', 'desc')
            ->first();
    }

    private function createCompanySubscription(Company $company, SubscriptionPlan $plan): void
    {
        CompanySubscription::create([
            'company_id' => $company->id,
            'subscription_plan_id' => $plan->id,
            'starts_at' => now(),
            'ends_at' => now()->addDays($plan->trial_days),
            'status' => 'trial',
            'auto_renew' => false,
            'trial_override_days' => null,
            'metadata' => [
                'auto_assigned' => true,
                'trial_plan' => true,
                'assigned_at' => now()->toISOString()
            ],
        ]);
    }
}
