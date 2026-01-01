<?php

namespace App\Models;

use App\Models\Relations\EmployeeLegalDocumentRelations;
use Illuminate\Database\Eloquent\Factories\HasFactory;


class EmployeeLegalDocument extends BaseModel
{
    use HasFactory, EmployeeLegalDocumentRelations;

    protected $fillable = [
        'employee_id',
        'document_type',
        'document_name',
        'document_path',
        'issue_date',
        'expiry_date',
        'notes',
        'is_verified',
        'verified_by',
        'verified_at',
    ];

    protected $casts = [
        'issue_date' => 'date',
        'expiry_date' => 'date',
        'is_verified' => 'boolean',
        'verified_at' => 'datetime',
    ];

    // Scopes
    public function scopeVerified($query)
    {
        return $query->where('is_verified', true);
    }

    public function scopeExpired($query)
    {
        return $query->where('expiry_date', '<', now());
    }

    // Methods
    public function markAsVerified($verifiedBy)
    {
        $this->update([
            'is_verified' => true,
            'verified_by' => $verifiedBy,
            'verified_at' => now(),
        ]);
    }
}