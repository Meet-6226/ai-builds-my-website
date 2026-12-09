<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Website extends Model
{
    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'approved' => 'array',
            'draft' => 'array',
            'published' => 'array',
            'published_at' => 'datetime',
        ];
    }

    public function sources(): HasMany
    {
        return $this->hasMany(Source::class);
    }
}
