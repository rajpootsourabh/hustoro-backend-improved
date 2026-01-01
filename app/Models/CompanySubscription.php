<?php

namespace App\Models;

use App\Models\Relations\CompanySubscriptionRelations;
use Illuminate\Database\Eloquent\Factories\HasFactory;


class CompanySubscription extends BaseModel
{
    use HasFactory, CompanySubscriptionRelations;

    protected $fillable = [
        'company_id',
        'subscription_plan_id',
        'starts_at',
        'ends_at',
        'status',
        'auto_renew',
        'canceled_at',
        'grace_ends_at',
        'trial_override_days',
        'metadata',
    ];

    protected $casts = [
        'starts_at' => 'datetime',
        'ends_at' => 'datetime',
        'canceled_at' => 'datetime',
        'grace_ends_at' => 'datetime',
        'auto_renew' => 'boolean',
        'metadata' => 'array',
    ];

    // Scopes
    public function scopeActive($query)
    {
        return $query->where('status', 'active');
    }

    public function scopeTrial($query)
    {
        return $query->where('status', 'trial');
    }

    public function scopeExpired($query)
    {
        return $query->where('status', 'expired');
    }

    // Methods
    public function isActive()
    {
        return $this->status === 'active' && $this->ends_at->isFuture();
    }

    public function isExpired()
    {
        return $this->status === 'expired' || $this->ends_at->isPast();
    }
}