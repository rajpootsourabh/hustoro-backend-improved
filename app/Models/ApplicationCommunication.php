<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;

class ApplicationCommunication extends BaseModel
{
    use HasFactory;

    protected $fillable = [
        'job_application_id', 'sent_by', 'type', 'subject',
        'message', 'direction', 'template_name', 'recipients',
        'attachments', 'metadata', 'status', 'message_id',
        'sent_at', 'delivered_at', 'read_at'
    ];

    protected $casts = [
        'sent_at' => 'datetime',
        'delivered_at' => 'datetime',
        'read_at' => 'datetime',
        'recipients' => 'array',
        'attachments' => 'array',
        'metadata' => 'array'
    ];

    public function jobApplication()
    {
        return $this->belongsTo(JobApplication::class);
    }

    public function sentBy()
    {
        return $this->belongsTo(User::class, 'sent_by');
    }
}