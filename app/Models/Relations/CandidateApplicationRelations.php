<?php

namespace App\Models\Relations;

use App\Models\Candidate;
use App\Models\CandidateApplicationComment;
use App\Models\CandidateApplicationCommunication;
use App\Models\CandidateApplicationLog;
use App\Models\CandidateApplicationReview;
use App\Models\InterviewAssignment;
use App\Models\JobPost;

trait CandidateApplicationRelations
{
    public function candidate()
    {
        return $this->belongsTo(Candidate::class);
    }

    public function jobPost()
    {
        return $this->belongsTo(JobPost::class);
    }

    public function comments()
    {
        return $this->hasMany(CandidateApplicationComment::class);
    }

    public function communications()
    {
        return $this->hasMany(CandidateApplicationCommunication::class);
    }

    public function logs()
    {
        return $this->hasMany(CandidateApplicationLog::class);
    }

    public function reviews()
    {
        return $this->hasMany(CandidateApplicationReview::class);
    }

    public function interviewAssignments()
    {
        return $this->hasMany(InterviewAssignment::class);
    }
}