<?php

namespace App\Models\Relations;

use App\Models\Candidate;
use App\Models\CompanySubscription;
use App\Models\Employee;
use App\Models\Event;
use App\Models\JobPost;
use App\Models\Role;
use App\Models\User;

trait CompanyRelations
{
    public function users()
    {
        return $this->hasMany(User::class);
    }

    public function employees()
    {
        return $this->hasMany(Employee::class);
    }

    public function candidates()
    {
        return $this->hasMany(Candidate::class);
    }

    public function jobPosts()
    {
        return $this->hasMany(JobPost::class);
    }

    public function subscriptions()
    {
        return $this->hasMany(CompanySubscription::class);
    }

    public function events()
    {
        return $this->hasMany(Event::class);
    }

    public function roles()
    {
        return $this->hasMany(Role::class);
    }

    public function activeSubscription()
    {
        return $this->hasOne(CompanySubscription::class)
                    ->where('status', 'active')
                    ->where('ends_at', '>', now())
                    ->latest();
    }
}