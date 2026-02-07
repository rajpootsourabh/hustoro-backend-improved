<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;

class JobPost extends BaseModel
{
    use HasFactory;

    protected $fillable = [
        'company_id',
        'posted_by',
        'job_title',
        'job_code',
        'job_location',
        'job_workplace',
        'office_location',
        'description',
        'department',
        'job_function',
        'employment_type',
        'experience_required',
        'education_required',
        'requirements',
        'benefits',
        'keywords',
        'min_salary',
        'max_salary',
        'currency',
        'status',
        'published_at',
        'show_on_career_page',
    ];

    protected $casts = [
        'published_at' => 'datetime',
        'min_salary' => 'decimal:2',
        'max_salary' => 'decimal:2',
    ];

    // Relationships
    public function company()
    {
        return $this->belongsTo(Company::class);
    }

    public function postedBy()
    {
        return $this->belongsTo(User::class, 'posted_by');
    }


    public function jobApplications()
    {
        return $this->hasMany(JobApplication::class);
    }

    // Scopes
    public function scopePublished($query)
    {
        return $query->where('status', 'published');
    }

    public function scopeActive($query)
    {
        return $query->whereIn('status', ['published', 'draft']);
    }

    public function scopeVisibleOnCareerPage($query)
    {
        return $query->where('show_on_career_page', true);
    }


    // Helper methods
    public function isPublished()
    {
        return $this->status === 'published';
    }

    public function isClosed()
    {
        return $this->status === 'closed';
    }

    public function isDraft()
    {
        return $this->status === 'draft';
    }

    public function isVisibleOnCareerPage()
    {
        return $this->show_on_career_page ?? true;
    }
}
