<?php

namespace App\Models;

use App\Models\Relations\EmployeePersonalDetailRelations;
use Illuminate\Database\Eloquent\Factories\HasFactory;


class EmployeePersonalDetail extends BaseModel
{
    use HasFactory, EmployeePersonalDetailRelations;

    protected $fillable = [
        'employee_id',
        'gender',
        'birthdate',
        'marital_status',
        'nationality',
        'country',
        'address',
        'social_media',
    ];

    protected $casts = [
        'birthdate' => 'date',
        'social_media' => 'array',
    ];
}