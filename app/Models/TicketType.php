<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use App\Services\Ticketing\InventoryService;

class TicketType extends Model
{
    use HasFactory;

    protected $fillable = [
        'event_id',
        'name',
        'description',
        'price',
        'tax_rate',
        'currency',
        'capacity',
        'max_per_order',
        'sales_start_at',
        'sales_end_at',
        'is_active',
    ];

    protected $casts = [
        'price' => 'integer',
        'tax_rate' => 'decimal:2',
        'capacity' => 'integer',
        'max_per_order' => 'integer',
        'is_active' => 'boolean',
        'sales_start_at' => 'datetime',
        'sales_end_at' => 'datetime',
    ];

    public function event(): BelongsTo
    {
        return $this->belongsTo(Event::class);
    }

    public function discountCodes(): HasMany
    {
        return $this->hasMany(TicketTypeDiscount::class);
    }

    public function orderItems(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public function scopeUnassigned(Builder $query): Builder
    {
        return $query->whereNull('event_id');
    }

    public function scopeAssigned(Builder $query): Builder
    {
        return $query->whereNotNull('event_id');
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }
    
    public function scopeWithInventory(Builder $query): Builder
    {
        return $query
            ->with('event')
            ->addSelect([

                'inventory_type_used' => InventoryService::countedTickets()
                    ->selectRaw('COUNT(*)')
                    ->join(
                        'order_items',
                        'order_items.id',
                        '=',
                        'tickets.order_item_id'
                    )
                    ->whereColumn(
                        'order_items.ticket_type_id',
                        'ticket_types.id'
                    ),

                'inventory_type_reserved' => InventoryService::reservedOrderItems()
                    ->selectRaw('COALESCE(SUM(order_items.quantity), 0)')
                    ->whereColumn(
                        'order_items.ticket_type_id',
                        'ticket_types.id'
                    ),

                'inventory_event_reserved' => InventoryService::reservedOrderItems()
                    ->selectRaw('COALESCE(SUM(order_items.quantity), 0)')
                    ->whereColumn(
                        'orders.event_id',
                        'ticket_types.event_id'
                    ),

                'inventory_event_used' => InventoryService::countedTickets()
                    ->selectRaw('COUNT(*)')
                    ->join(
                        'order_items',
                        'order_items.id',
                        '=',
                        'tickets.order_item_id'
                    )
                    ->join(
                        'orders',
                        'orders.id',
                        '=',
                        'order_items.order_id'
                    )
                    ->whereColumn(
                        'orders.event_id',
                        'ticket_types.event_id'
                    ),

            ]);
    }
}