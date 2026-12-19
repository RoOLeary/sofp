<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class TicketType extends Model
{
    use HasFactory;

    protected $fillable = [
        'event_id',
        'name',
        'description',
        'price',
        'currency',
        'capacity',
        'max_per_order',
        'sales_start_at',
        'sales_end_at',
        'is_active',
    ];

    protected $casts = [
        'price' => 'integer',
        'capacity' => 'integer',
        'max_per_order' => 'integer',
        'is_active' => 'boolean',
        'sales_start_at' => 'datetime',
        'sales_end_at' => 'datetime',
    ];

    public function event()
    {
        return $this->belongsTo(Event::class);
    }
}