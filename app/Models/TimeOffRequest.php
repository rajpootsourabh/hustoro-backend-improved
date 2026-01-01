<?php

namespace App\Models;

use App\Models\Relations\TimeOffRequestRelations;
use Illuminate\Database\Eloquent\Factories\HasFactory;


class TimeOffRequest extends BaseModel
{
    use HasFactory, TimeOffRequestRelations;

    protected $fillable = [
        'employee_id',
        'manager_id',
        'time_off_type_id',
        'start_date',
        'end_date',
        'first_day_type',
        'last_day_type',
        'total_days',
        'note',
        'attachment',
        'status',
        'updated_by',
        'manager_note',
    ];

    protected $casts = [
        'start_date' => 'date',
        'end_date' => 'date',
    ];
}