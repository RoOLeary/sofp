<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Speaker extends Model
{
    protected $fillable = [
        'speaker_category_id',
        'name',
        'role',
        'bio',
        'image_url',
    ];

    public function category(): BelongsTo
    {
        return $this->belongsTo(SpeakerCategory::class,
            'speaker_category_id'
        );
    }

    public function events(): BelongsToMany
    {
        return $this->belongsToMany(Event::class)
            ->withPivot('talk_title')
            ->withTimestamps();
    }
}