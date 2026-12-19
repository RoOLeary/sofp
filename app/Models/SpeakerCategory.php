<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SpeakerCategory extends Model
{
    protected $fillable = [
        'name',
        'slug',
    ];

    public function speakers(): HasMany
    {
        return $this->hasMany(Speaker::class);
    }
}