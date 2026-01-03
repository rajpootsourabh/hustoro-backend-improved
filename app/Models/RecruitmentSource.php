<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;

class RecruitmentSource extends BaseModel
{
    use HasFactory;

    protected $fillable = [
        'company_id', 'name', 'type', 'website', 'is_active',
        'metadata', 'api_key', 'webhook_url'
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'metadata' => 'array'
    ];

    public function company()
    {
        return $this->belongsTo(Company::class);
    }

    public function candidates()
    {
        return $this->hasMany(Candidate::class);
    }
}