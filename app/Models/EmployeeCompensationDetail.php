<?php

namespace App\Models;

use App\Models\Relations\EmployeeCompensationDetailRelations;
use Illuminate\Database\Eloquent\Factories\HasFactory;


class EmployeeCompensationDetail extends BaseModel
{
    use HasFactory, EmployeeCompensationDetailRelations;

    protected $fillable = [
        'employee_id',
        'salary',
        'currency',
        'pay_frequency',
        'bank_name',
        'account_number',
        'iban',
        'tax_id',
    ];
}