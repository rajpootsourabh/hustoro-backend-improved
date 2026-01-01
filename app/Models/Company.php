<?php

namespace App\Models;

use App\Models\Relations\CompanyRelations;
use App\Models\Scopes\CompanyScopes;
use Illuminate\Database\Eloquent\Factories\HasFactory;


class Company extends BaseModel
{
    use HasFactory, CompanyRelations, CompanyScopes;

    protected $fillable = [
        'name',
        'website',
        'size',
        'phone_number',
        'company_logo',
        'company_description',
        'evaluating_website',
        'status',
        'is_active',
        'approved_at',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'approved_at' => 'datetime',
    ];
}