<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Source extends Model
{
    protected $guarded = [];

    protected $hidden = ['data'];

    protected function casts(): array
    {
        return ['suggestions' => 'array', 'selected' => 'boolean'];
    }
}
