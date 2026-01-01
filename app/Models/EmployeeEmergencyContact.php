<?php

namespace App\Models;

use App\Models\Relations\EmployeeEmergencyContactRelations;
use Illuminate\Database\Eloquent\Factories\HasFactory;


class EmployeeEmergencyContact extends BaseModel
{
    use HasFactory, EmployeeEmergencyContactRelations;

    protected $fillable = [
        'employee_id',
        'contact_name',
        'contact_phone',
        'relationship',
        'address',
        'is_primary',
    ];

    protected $casts = [
        'is_primary' => 'boolean',
    ];
}