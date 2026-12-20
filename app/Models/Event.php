<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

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
}