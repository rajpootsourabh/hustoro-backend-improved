<?php

namespace App\Models;

use App\Models\Relations\EmployeeLeaveBalanceRelations;
use Illuminate\Database\Eloquent\Factories\HasFactory;


class EmployeeLeaveBalance extends BaseModel
{
    use HasFactory, EmployeeLeaveBalanceRelations;

    protected $fillable = [
        'employee_id',
        'time_off_type_id',
        'year',
        'allocated_days',
        'used_days',
        'carried_forward',
    ];

    protected $casts = [
        'allocated_days' => 'decimal:2',
        'used_days' => 'decimal:2',
        'carried_forward' => 'decimal:2',
    ];

    // Methods
    public function getAvailableDaysAttribute()
    {
        return $this->allocated_days - $this->used_days;
    }

    public function hasSufficientDays($requestedDays)
    {
        return $this->getAvailableDaysAttribute() >= $requestedDays;
    }
}