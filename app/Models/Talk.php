<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Talk extends Model
{
    use HasFactory;

    protected $fillable = [
        'event_id',
        'title',
        'slug',
        'excerpt',
        'description',
        'type',
        'stage',
        'image_url',
        'recording_url',
        'starts_at',
        'ends_at',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
        ];
    }

    public function event(): BelongsTo
    {
        return $this->belongsTo(Event::class);
    }

    public function speakers(): BelongsToMany
    {
        return $this->belongsToMany(Speaker::class, 'talk_speaker')
            ->withTimestamps();
    }

    public function scopePubliclyVisible(Builder $query): Builder
    {
        return $query
            ->where('talks.status', 'published')
            ->whereHas('event', function ($query) {
                $query->where('status', 'published');
            });
    }
}