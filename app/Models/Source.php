<?php

namespace App\Models;

use App\Models\Relations\SourceRelations;
use Illuminate\Database\Eloquent\Factories\HasFactory;


class Source extends BaseModel
{
    use HasFactory, SourceRelations;

    protected $fillable = [
        'name',
    ];
}