<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class OrderItem extends Model
{
    use HasFactory;
    protected $fillable = ['order_id', 'ticket_type_id', 'ticket_name', 'quantity', 'unit_price', 'total'];
    protected $casts = ['quantity' => 'integer', 'unit_price' => 'integer', 'total' => 'integer'];

    public function order() { return $this->belongsTo(Order::class); }
    public function ticketType() { return $this->belongsTo(TicketType::class); }
    public function tickets() { return $this->hasMany(Ticket::class); }
}
