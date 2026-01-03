<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;

class Document extends BaseModel
{
    use HasFactory;

    protected $fillable = [
        'code', 'name', 'description', 'path', 'file_name',
        'mime_type', 'file_size', 'is_fillable', 'is_active'
    ];

    protected $casts = [
        'is_fillable' => 'boolean',
        'is_active' => 'boolean'
    ];

    public function stageDocuments()
    {
        return $this->hasMany(StageDocument::class);
    }

    public function filledDocuments()
    {
        return $this->hasMany(FilledDocument::class);
    }
}