<?php

namespace App\Models\Relations;

use App\Models\User;

trait TodoRelations
{
    public function user()
    {
        return $this->belongsTo(User::class);
    }
}