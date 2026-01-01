<?php

namespace App\Models;

use App\Models\Relations\TodoRelations;
use App\Models\Scopes\TodoScopes;
use Illuminate\Database\Eloquent\Factories\HasFactory;


class Todo extends BaseModel
{
    use HasFactory, TodoRelations, TodoScopes;

    protected $fillable = [
        'user_id',
        'title',
        'description',
        'due_date',
        'priority',
        'is_completed',
        'completed_at',
    ];

    protected $casts = [
        'due_date' => 'date',
        'is_completed' => 'boolean',
        'completed_at' => 'datetime',
    ];

    // Methods
    public function markAsCompleted()
    {
        $this->update([
            'is_completed' => true,
            'completed_at' => now(),
        ]);
    }
}