<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Support\Facades\Storage;
use Illuminate\Database\Eloquent\Builder;

class Speaker extends Model
{
    protected $fillable = [
        'speaker_category_id',
        'name',
        'role',
        'bio',
        'image_url',
        'social_links',
        'image_path',
        'status',
        'is_featured',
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
            'is_featured' => 'boolean',
        ];
    }

    public function scopePubliclyVisible(Builder $query): Builder
    {
        return $query->where('speakers.status', 'published');
    }

    protected function imageUrl(): Attribute
    {
        return Attribute::make(
            get: function (?string $value, array $attributes): ?string {
                if (!empty($attributes['image_path'])) {
                    return Storage::disk(
                        config('filesystems.media_disk', 'public')
                    )->url($attributes['image_path']);
                }

                return $value;
            },
        );
    }
}