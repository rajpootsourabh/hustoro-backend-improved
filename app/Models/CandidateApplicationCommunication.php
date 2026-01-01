<?php

namespace App\Models;

use App\Models\Relations\CandidateApplicationCommunicationRelations;
use Illuminate\Database\Eloquent\Factories\HasFactory;


class CandidateApplicationCommunication extends BaseModel
{
    use HasFactory, CandidateApplicationCommunicationRelations;

    protected $fillable = [
        'candidate_application_id',
        'sent_by',
        'type',
        'subject',
        'message',
        'sent_at',
        'metadata',
    ];

    protected $casts = [
        'sent_at' => 'datetime',
        'metadata' => 'array',
    ];
}