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
        'social_links',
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

   public function talks(): BelongsToMany
    {
        return $this->belongsToMany(Talk::class, 'talk_speaker')
            ->withTimestamps();
    }

    protected function casts(): array
    {
        return [
            'social_links' => 'array',
        ];
    }
}