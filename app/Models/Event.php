<?php

namespace App\Models;

use App\Models\Relations\EventRelations;
use Illuminate\Database\Eloquent\Factories\HasFactory;


class Event extends BaseModel
{
    use HasFactory, EventRelations;

    protected $fillable = [
        'company_id',
        'created_by',
        'title',
        'description',
        'date',
        'time',
        'visibility',
        'location',
        'attendees',
    ];

    protected $casts = [
        'date' => 'date',
        'attendees' => 'array',
    ];
}