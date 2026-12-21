<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Support\Facades\Storage;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Event extends Model
{
    use HasFactory;

    protected $fillable = [
        'event_category_id',
        'title',
        'slug',
        'description',
        'venue',
        'location',
        'image_url',
        'link',
        'starts_at',
        'ends_at',
        'capacity',
        'status',
        'image_url',
        'link',
        'capacity',
        'image_path',
        'venue_id',
    ];

    protected $casts = [
        'starts_at' => 'datetime',
        'ends_at' => 'datetime',
        'capacity' => 'integer',
    ];

    public function category()
    {
        return $this->belongsTo(
            EventCategory::class,
            'event_category_id'
        );

    }

    public function talks(): HasMany
    {
        return $this->hasMany(Talk::class);
    }

    public function speakers(): BelongsToMany
    {
    return $this->belongsToMany(Speaker::class)
        ->withPivot('talk_title')
        ->withTimestamps();
    }

    public function ticketTypes()
    {
        return $this->hasMany(TicketType::class);
    }

    public function venueRecord(): BelongsTo
    {
        return $this->belongsTo(Venue::class, 'venue_id');
    }

    public function selectionLabel(): string
    {
        return implode(' · ', [
            $this->title,

            $this->starts_at?->format('d M Y, H:i')
                ?? 'Not scheduled',

            $this->venueRecord?->name
                ?? $this->venue
                ?? 'No venue assigned',
        ]);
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