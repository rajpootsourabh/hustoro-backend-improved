<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;

class Candidate extends BaseModel
{
    use HasFactory;

    protected $fillable = [
        'company_id',
        'user_id',
        'first_name',
        'last_name',
        'email',
        'phone',
        'current_designation',
        'total_experience',
        'current_ctc',
        'expected_ctc',
        'notice_period',
        'current_company',
        'country',
        'location',
        'education',
        'assigned_to',
        'source',
        'profile_pic',
        'resume',
        'additional_info',
        'social_profiles',
        'status'
    ];

    protected $casts = [
        'additional_info' => 'array',
        'social_profiles' => 'array',
        'total_experience' => 'decimal:1',
        'current_ctc' => 'decimal:2',
        'expected_ctc' => 'decimal:2'
    ];

    public function company()
    {
        return $this->belongsTo(Company::class);
    }


    public function jobApplications()
    {
        return $this->hasMany(JobApplication::class);
    }

    public function user()
    {
        // This assumes candidates table has a 'user_id' foreign key
        return $this->belongsTo(User::class, 'user_id');
    }
}
