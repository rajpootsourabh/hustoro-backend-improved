<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;

class ApplicationComment extends BaseModel
{
    use HasFactory;

    protected $fillable = [
        'job_application_id', 'commented_by', 'comment',
        'is_internal', 'comment_type', 'metadata'
    ];

    protected $casts = [
        'is_internal' => 'boolean',
        'metadata' => 'array'
    ];

    public function jobApplication()
    {
        return $this->belongsTo(JobApplication::class);
    }

    public function commentedBy()
    {
        return $this->belongsTo(User::class, 'commented_by');
    }
}