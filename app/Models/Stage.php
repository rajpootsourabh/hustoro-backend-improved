<?php

namespace App\Models;

use App\Models\Relations\StageRelations;
use Illuminate\Database\Eloquent\Factories\HasFactory;


class Stage extends BaseModel
{
    use HasFactory, StageRelations;

    protected $fillable = [
        'name',
        'slug',
        'description',
        'order',
        'is_active',
        'color',
    ];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    // Scopes
    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    public function scopeOrdered($query)
    {
        return $query->orderBy('order');
    }
}