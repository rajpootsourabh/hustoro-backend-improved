<?php

namespace App\Models;

use App\Models\Relations\TimeOffTypeRelations;
use Illuminate\Database\Eloquent\Factories\HasFactory;


class TimeOffType extends BaseModel
{
    use HasFactory, TimeOffTypeRelations;

    protected $fillable = [
        'name',
        'slug',
        'description',
        'color',
        'is_paid',
        'requires_approval',
        'requires_attachment',
        'max_days_per_year',
        'is_active',
    ];

    protected $casts = [
        'is_paid' => 'boolean',
        'requires_approval' => 'boolean',
        'requires_attachment' => 'boolean',
        'is_active' => 'boolean',
    ];

    // Scopes
    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    public function scopePaid($query)
    {
        return $query->where('is_paid', true);
    }
}