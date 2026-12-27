<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class OrderItem extends Model
{
    use HasFactory;
    protected $fillable = [
        'order_id',
        'ticket_type_id',
        'ticket_name',
        'quantity',
        'unit_price',
        'total',
        'original_unit_price',
        'discount_total',
        'discount_code',
        'tax_rate',
        'tax_total',
        'net_total',
    ];
    protected $casts = [
        'quantity' => 'integer',
        'unit_price' => 'integer',
        'total' => 'integer',
        'original_unit_price' => 'integer',
        'discount_total' => 'integer',
        'tax_rate' => 'decimal:2',
        'tax_total' => 'integer',
        'net_total' => 'integer',
    ];

    public function order() { return $this->belongsTo(Order::class); }
    public function ticketType() { return $this->belongsTo(TicketType::class); }
    public function tickets() { return $this->hasMany(Ticket::class); }
}
